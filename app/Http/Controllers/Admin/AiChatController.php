<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiActionProposal;
use App\Models\AiChatMessage;
use App\Models\Setting;
use App\Services\AiActionService;
use App\Services\AiPermissionService;
use App\Services\AiQueryService;
use App\Services\BusinessContextService;
use App\Services\GroqChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AiChatController extends Controller
{
    public function chat(
        Request $request,
        GroqChatService $chat,
        BusinessContextService $business,
        AiActionService $actions,
        AiQueryService $queries,
        AiPermissionService $aiPermissions
    ) {
        $user = $request->user();

        if (! $aiPermissions->canUseAssistant($user)) {
            return response()->json(['error' => 'AI Assistant filhal band hai ya aapke role ko iski ijazat nahi hai.'], 403);
        }

        $data = $request->validate([
            'message'           => ['required', 'string', 'max:2000'],
            'history'           => ['nullable', 'array', 'max:20'],
            'history.*.role'    => ['required_with:history', 'in:user,assistant'],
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

        $this->persistMessage($user->id, 'user', $data['message']);

        $writeTools = $actions->tools($user);
        $readTools  = $queries->readTools($user);
        $allTools   = array_merge($readTools, $writeTools);

        $systemPrompt = $this->systemPrompt()
            . "\n\n" . $this->actionPrompt($writeTools, $readTools)
            . "\n\n" . $business->snapshot($data['message'], $user);

        try {
            $result = $chat->chat($messages, $systemPrompt, $allTools);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }

        // If the model called read-only live query tools, run them now and synthesize a final accurate answer.
        if (! empty($result['tool_calls'])) {
            $readCalls  = [];
            $writeCalls = [];
            foreach ($result['tool_calls'] as $call) {
                $toolName = (string) ($call['name'] ?? '');
                if ($queries->isReadTool($toolName)) {
                    $readCalls[] = $call;
                } else {
                    $writeCalls[] = $call;
                }
            }

            if (! empty($readCalls) && empty($writeCalls)) {
                $queryOutputs = [];
                foreach (array_slice($readCalls, 0, 3) as $rc) {
                    $queryOutputs[] = $queries->executeReadTool((string) $rc['name'], (array) ($rc['arguments'] ?? []), $user);
                }
                $augmentedMessages = $messages;
                $augmentedMessages[] = [
                    'role'    => 'assistant',
                    'content' => 'Fetched live database query results.',
                ];
                $augmentedMessages[] = [
                    'role'    => 'user',
                    'content' => "LIVE QUERY RESULTS:\n" . implode("\n\n", $queryOutputs) . "\n\nAb in exact numbers se mukhtasar aur wazeh jawab dein (same language me).",
                ];

                try {
                    $final = $chat->chat($augmentedMessages, $this->systemPrompt(), []);
                    $replyText = $final['content'] ?: implode("\n", $queryOutputs);
                } catch (\RuntimeException $e) {
                    $replyText = implode("\n", $queryOutputs);
                }

                $this->persistMessage($user->id, 'assistant', $replyText);

                return response()->json([
                    'reply' => $replyText,
                    'model' => $chat->model(),
                ]);
            }

            // Support up to 3 write actions in a single turn (multi-action confirmation cards).
            $actionCards = [];
            $errors      = [];
            $printResult = null;

            foreach (array_slice($writeCalls, 0, 3) as $call) {
                try {
                    $proposal = $actions->propose($user, (string) $call['name'], (array) ($call['arguments'] ?? []));
                } catch (\RuntimeException $e) {
                    $errors[] = $e->getMessage();
                    continue;
                }

                if (isset($proposal['print_url'])) {
                    $printResult = $proposal;
                    continue;
                }

                $row = AiActionProposal::create([
                    'user_id'    => $user->id,
                    'type'       => $proposal['type'],
                    'payload'    => $proposal['payload'],
                    'status'     => 'pending',
                    'expires_at' => now()->addMinutes(10),
                ]);

                $actionCards[] = [
                    'id'          => $row->id,
                    'title'       => $proposal['title'],
                    'lines'       => $proposal['lines'],
                    'confirm_url' => route('admin.ai.actions.confirm', $row),
                    'cancel_url'  => route('admin.ai.actions.cancel', $row),
                ];
            }

            if ($printResult && empty($actionCards)) {
                $this->persistMessage($user->id, 'assistant', (string) $printResult['reply']);
                return response()->json([
                    'reply'       => $printResult['reply'],
                    'print_url'   => $printResult['print_url'],
                    'print_label' => $printResult['print_label'] ?? 'Slip print karein',
                    'model'       => $chat->model(),
                ]);
            }

            if (empty($actionCards)) {
                $errReply = implode("\n", $errors) ?: 'Action taiyar nahi ho saka.';
                $this->persistMessage($user->id, 'assistant', $errReply);
                return response()->json([
                    'reply' => $errReply,
                    'model' => $chat->model(),
                ]);
            }

            $replyText = $result['content'] ?: (count($actionCards) > 1
                ? count($actionCards) . ' actions taiyar hain — neeche Confirm karein:'
                : $actionCards[0]['title']);

            if (! empty($errors)) {
                $replyText .= "\n" . implode("\n", $errors);
            }

            $this->persistMessage($user->id, 'assistant', $replyText);

            return response()->json([
                'reply'   => $replyText,
                'action'  => $actionCards[0],
                'actions' => $actionCards,
                'model'   => $chat->model(),
            ]);
        }

        $replyText = (string) ($result['content'] ?? '');
        $this->persistMessage($user->id, 'assistant', $replyText);

        return response()->json([
            'reply' => $replyText,
            'model' => $chat->model(),
        ]);
    }

    /**
     * Load persistent chat history + proactive daily insights for the current user.
     */
    public function history(Request $request, AiQueryService $queries, AiPermissionService $aiPermissions)
    {
        $user = $request->user();
        if (! $aiPermissions->canUseAssistant($user)) {
            return response()->json(['messages' => [], 'insights' => []]);
        }

        $messages = [];
        if (Schema::hasTable('ai_chat_messages')) {
            $messages = AiChatMessage::where('user_id', $user->id)
                ->orderByDesc('id')
                ->limit(30)
                ->get(['role', 'content', 'created_at'])
                ->reverse()
                ->values()
                ->map(fn ($m) => [
                    'role'    => $m->role,
                    'content' => $m->content,
                ])
                ->all();
        }

        return response()->json([
            'messages' => $messages,
            'insights' => $queries->dailyInsights($user),
        ]);
    }

    /**
     * Clear persistent chat history for the current user.
     */
    public function clearHistory(Request $request)
    {
        if (Schema::hasTable('ai_chat_messages')) {
            AiChatMessage::where('user_id', $request->user()->id)->delete();
        }

        return response()->json(['cleared' => true]);
    }

    /**
     * Transcribe voice recording (Urdu / Roman Urdu / English) via Groq Whisper.
     */
    public function transcribe(Request $request, GroqChatService $groq, AiPermissionService $aiPermissions)
    {
        if (! $aiPermissions->canUseAssistant($request->user())) {
            return response()->json(['error' => 'AI Assistant ki ijazat nahi hai.'], 403);
        }

        $request->validate([
            'audio' => ['required', 'file', 'max:10240'], // 10MB max
        ]);

        $file = $request->file('audio');
        $ext  = strtolower($file->getClientOriginalExtension() ?: 'webm');
        if (! in_array($ext, ['webm', 'mp3', 'wav', 'ogg', 'm4a', 'mp4'], true)) {
            $ext = 'webm';
        }

        try {
            $text = $groq->transcribeAudio($file->getRealPath(), 'voice.' . $ext);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json(['text' => $text]);
    }

    /**
     * Scan a receipt / bill / bilty photo via Groq Vision.
     */
    public function scanReceipt(Request $request, GroqChatService $groq, AiPermissionService $aiPermissions)
    {
        if (! $aiPermissions->canUseAssistant($request->user())) {
            return response()->json(['error' => 'AI Assistant ki ijazat nahi hai.'], 403);
        }

        $request->validate([
            'image' => ['required', 'image', 'max:6144'], // 6MB max
            'note'  => ['nullable', 'string', 'max:300'],
        ]);

        $file   = $request->file('image');
        $mime   = $file->getMimeType() ?: 'image/jpeg';
        $base64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file->getRealPath()));

        try {
            $summary = $groq->analyzeReceiptImage($base64, $request->input('note'));
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        $this->persistMessage($request->user()->id, 'user', '[Receipt/Bill Photo Scanned]' . ($request->input('note') ? ' ' . $request->input('note') : ''));
        $this->persistMessage($request->user()->id, 'assistant', $summary);

        return response()->json(['reply' => $summary]);
    }

    protected function persistMessage(int $userId, string $role, string $content): void
    {
        if (trim($content) === '' || ! Schema::hasTable('ai_chat_messages')) {
            return;
        }

        try {
            AiChatMessage::create([
                'user_id' => $userId,
                'role'    => $role,
                'content' => mb_substr($content, 0, 4000),
            ]);
        } catch (\Throwable $e) {
            // Never break chat flow if history write fails
        }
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
            . '(2) Never invent numbers; if a module or value is NOT present in the snapshot or query results, '
            . 'it means this user does NOT have permission to view that section — politely reply: "Aapke account ko is section ki permission nahi hai." '
            . '(3) Keep answers short and practical; prefer a short list or 1-3 sentences. '
            . '(4) Reply in the same language the user writes in (English, Urdu or Roman Urdu).';
    }

    protected function actionPrompt(array $writeTools = [], array $readTools = []): string
    {
        $readNames  = array_values(array_filter(array_map(fn ($t) => $t['function']['name'] ?? '', $readTools)));
        $writeNames = array_values(array_filter(array_map(fn ($t) => $t['function']['name'] ?? '', $writeTools)));

        $parts = [];
        if (! empty($readNames)) {
            $parts[] = 'LIVE QUERY TOOLS (read-only, run automatically): ' . implode(', ', $readNames)
                . '. Use these whenever the user asks for date-range reports, top selling items, specific customer/vendor ledgers, or exact product stock not already in the snapshot.';
        }

        if (empty($writeNames)) {
            $parts[] = 'WRITE ACTIONS: None enabled for this user (read-only mode). Do not claim you can create, edit, delete, or save any record.';
        } else {
            $parts[] = 'WRITE ACTIONS: You can propose these tasks by calling tools: ' . implode(', ', $writeNames) . '. '
                . 'You may call up to 3 write tools in one turn if the user asks for multiple tasks together (e.g. an expense + a payment). '
                . 'If the user explicitly asks for test/demo/sample/dummy products, call create_test_products (default 10). '
                . 'Never guess missing names, amounts or accounts — ask clearly instead. '
                . 'A write tool call creates a Confirmation Card and does NOT save until the user presses Confirm, so never say it is already saved. Keep text next to tool calls to one short line.';
        }

        return implode("\n", $parts);
    }
}
