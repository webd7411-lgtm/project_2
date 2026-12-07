<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiActionProposal;
use App\Models\Setting;
use App\Services\AiActionService;
use App\Services\AiPermissionService;
use App\Services\BusinessContextService;
use App\Services\GroqChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiChatController extends Controller
{
    public function chat(
        Request $request,
        GroqChatService $chat,
        BusinessContextService $business,
        AiActionService $actions,
        AiPermissionService $aiPermissions
    ) {
        $user = $request->user();

        if (! $aiPermissions->canUseAssistant($user)) {
            return response()->json(['error' => 'AI Assistant filhal band hai ya aapke role ko iski ijazat nahi hai.'], 403);
        }

        $data = $request->validate([
            'message'         => ['required', 'string', 'max:2000'],
            'history'         => ['nullable', 'array', 'max:20'],
            'history.*.role'  => ['required_with:history', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string', 'max:2000'],
        ]);

        $messages = [];
        foreach ($data['history'] ?? [] as $item) {
            $messages[] = [
                'role'    => $item['role'],
                'content' => $item['content'],
            ];
        }
        $messages[] = ['role' => 'user', 'content' => $data['message']];

        $tools = $actions->tools($user);

        $systemPrompt = $this->systemPrompt()
            . "\n\n" . $this->actionPrompt($tools)
            . "\n\n" . $business->snapshot($data['message']);

        try {
            $result = $chat->chat($messages, $systemPrompt, $tools);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }

        if (empty($result['tool_calls'])) {
            return response()->json([
                'reply' => $result['content'],
                'model' => $chat->model(),
            ]);
        }

        // One action per turn: validate it against real data and hand the user a
        // confirmation card. Nothing is written until they press Confirm.
        $call = $result['tool_calls'][0];

        try {
            $proposal = $actions->propose($user, (string) $call['name'], (array) $call['arguments']);
        } catch (\RuntimeException $e) {
            return response()->json([
                'reply' => $e->getMessage(),
                'model' => $chat->model(),
            ]);
        }

        if (isset($proposal['print_url'])) {
            return response()->json([
                'reply'       => $proposal['reply'],
                'print_url'   => $proposal['print_url'],
                'print_label' => $proposal['print_label'] ?? 'Slip print karein',
                'model'       => $chat->model(),
            ]);
        }

        $row = AiActionProposal::create([
            'user_id'    => $user->id,
            'type'       => $proposal['type'],
            'payload'    => $proposal['payload'],
            'status'     => 'pending',
            'expires_at' => now()->addMinutes(10),
        ]);

        return response()->json([
            'reply'  => $result['content'] ?: $proposal['title'],
            'action' => [
                'id'          => $row->id,
                'title'       => $proposal['title'],
                'lines'       => $proposal['lines'],
                'confirm_url' => route('admin.ai.actions.confirm', $row),
                'cancel_url'  => route('admin.ai.actions.cancel', $row),
            ],
            'model'  => $chat->model(),
        ]);
    }

    /**
     * Confirm and execute a pending proposal. The row is locked so a double
     * click can never post the same payment or stock change twice.
     */
    public function confirm(Request $request, AiActionProposal $proposal, AiActionService $actions, AiPermissionService $aiPermissions)
    {
        abort_unless((int) $proposal->user_id === (int) $request->user()->id, 403);

        if (! $aiPermissions->canUseAssistant($request->user())) {
            return response()->json(['error' => 'AI Assistant filhal band hai ya aapke role ko iski ijazat nahi hai.'], 403);
        }

        $proposal->refresh();

        if ($proposal->status === 'pending' && $proposal->expires_at && $proposal->expires_at->isPast()) {
            $proposal->update(['status' => 'expired']);

            return response()->json(['error' => 'Confirm karne ka waqt (10 minute) guzar gaya. Dobara kahein.'], 422);
        }

        try {
            $result = DB::transaction(function () use ($proposal, $request, $actions) {
                $locked = AiActionProposal::whereKey($proposal->getKey())->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'pending') {
                    throw new \RuntimeException('Ye action pehle hi ' . $locked->status . ' ho chuka hai.');
                }

                if ($locked->expires_at && $locked->expires_at->isPast()) {
                    throw new \RuntimeException('Confirm karne ka waqt (10 minute) guzar gaya. Dobara kahein.');
                }

                $result = $actions->execute($locked, $request->user());

                $locked->update([
                    'status'      => 'confirmed',
                    'executed_at' => now(),
                    'result'      => $result,
                ]);

                return $result;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json($result);
    }

    public function cancel(Request $request, AiActionProposal $proposal)
    {
        abort_unless((int) $proposal->user_id === (int) $request->user()->id, 403);

        if ($proposal->status === 'pending') {
            $proposal->update(['status' => 'cancelled']);
        }

        return response()->json(['message' => 'Cancel ho gaya.']);
    }

    protected function systemPrompt(): string
    {
        $shopName = Setting::getValue('shop_name', 'Ali Cut Peace');

        return 'You are the assistant inside "' . $shopName . '", a shop management system '
            . '(inventory, POS sales, purchases, customers/vendors, expenses and reports). '
            . 'A LIVE DATA SNAPSHOT from the database is included below the instructions. '
            . 'Rules: (1) When the user asks about sales, dues, ledgers, stock, expenses or account balances, '
            . 'answer with the exact numbers from that snapshot and state the currency symbol. '
            . '(2) Never invent numbers; if the value is not in the snapshot, say the data is not available '
            . 'and tell which page shows it (e.g. Reports > Customer Ledger, Reports > Vendor Ledger, Reports > Sales). '
            . '(3) Keep answers short and practical; prefer a short list or 1-3 sentences. '
            . '(4) Reply in the same language the user writes in (English, Urdu or Roman Urdu).';
    }

    protected function actionPrompt(array $tools = []): string
    {
        $enabledNames = array_map(fn ($t) => $t['function']['name'] ?? '', $tools);
        $enabledNames = array_values(array_filter($enabledNames));

        if (empty($enabledNames)) {
            return 'ACTIONS: You have NO action tools enabled for this user (read-only mode). '
                . 'Do not claim you can create, edit, delete, or save any record.';
        }

        return 'ACTIONS: You can perform only these enabled tasks by calling a tool: ' . implode(', ', $enabledNames) . '. '
            . 'Call a tool only when the user clearly asks you to DO that task. Call at most one tool per turn. '
            . 'Never guess the customer/product name, amount or account: if something is missing or unclear, '
            . 'ask for it in a normal reply instead of calling a tool. '
            . 'A tool call does NOT save anything - the user gets a confirmation card and must press Confirm, '
            . 'so never say the work is done. Keep the text next to a tool call to one short line. '
            . 'Only use the tools listed above; never invent another action, and never claim a record was '
            . 'created, edited, cancelled or deleted unless the tool call succeeded.';
    }
}
