<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class GroqChatService
{
    protected Client $client;

    protected string $apiKey;

    protected string $baseUrl;

    protected string $model;

    public function __construct()
    {
        $this->apiKey  = (string) config('services.groq.key');
        $this->baseUrl = rtrim((string) config('services.groq.base_url', 'https://api.groq.com/openai/v1'), '/');
        $this->model   = (string) config('services.groq.model', 'openai/gpt-oss-120b');

        $this->client = new Client([
            'base_uri'        => $this->baseUrl . '/',
            'timeout'         => 30,
            'connect_timeout' => 10,
            'http_errors'     => false,
        ]);
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    public function model(): string
    {
        return $this->model;
    }

    /**
     * Plain text reply (kept for callers that do not use tools).
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    public function reply(array $messages, ?string $systemPrompt = null): string
    {
        $result = $this->chat($messages, $systemPrompt);

        return (string) $result['content'];
    }

    /**
     * One chat turn, optionally with tool definitions.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<int, array<string, mixed>>  $tools
     * @return array{content: string|null, tool_calls: array<int, array{name: string, arguments: array, id: string|null}>}
     *
     * @throws \RuntimeException on missing key, network failure, rate limit or malformed response
     */
    public function chat(array $messages, ?string $systemPrompt = null, array $tools = []): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Groq API key missing. Please set GROQ_API_KEY in the .env file.');
        }

        $data = $this->send($messages, $systemPrompt, $tools);

        // Model/key without tool-calling support: retry once as a plain chat.
        if ($data === null) {
            $data = $this->send($messages, $systemPrompt, []);
        }

        $message = $data['choices'][0]['message'] ?? [];

        $toolCalls = [];
        foreach ((array) ($message['tool_calls'] ?? []) as $call) {
            $function  = $call['function'] ?? [];
            $arguments = json_decode((string) ($function['arguments'] ?? ''), true);

            if (! empty($function['name'])) {
                $toolCalls[] = [
                    'name'      => (string) $function['name'],
                    'arguments' => is_array($arguments) ? $arguments : [],
                    'id'        => $call['id'] ?? null,
                ];
            }
        }

        $content = $message['content'] ?? null;

        if (empty($toolCalls) && (! is_string($content) || trim($content) === '')) {
            throw new \RuntimeException('AI ne khali jawab bheja. Dobara try karein.');
        }

        return [
            'content'    => is_string($content) ? trim($content) : null,
            'tool_calls' => $toolCalls,
        ];
    }

    /**
     * Send a request. Returns null when the model cannot use the given tools.
     *
     * @throws \RuntimeException
     */
    protected function send(array $messages, ?string $systemPrompt, array $tools): ?array
    {
        $payload = [
            'model'       => $this->model,
            'messages'    => $systemPrompt
                ? array_merge([['role' => 'system', 'content' => $systemPrompt]], $messages)
                : $messages,
            'temperature' => $tools ? 0.2 : 0.6,
            'max_tokens'  => 800,
            'top_p'       => 1,
        ];

        if (! empty($tools)) {
            $payload['tools']       = $tools;
            $payload['tool_choice'] = 'auto';
        }

        try {
            $response = $this->client->post('chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ],
                'json' => $payload,
            ]);
        } catch (GuzzleException $e) {
            Log::error('Groq request failed: ' . $e->getMessage());

            throw new \RuntimeException('AI service se connect nahi ho saka. Internet/API key check karein.');
        }

        $status = $response->getStatusCode();
        $body   = (string) $response->getBody();
        $data   = json_decode($body, true);

        if (! empty($tools) && $status === 400) {
            $apiMessage = strtolower((string) (is_array($data) ? ($data['error']['message'] ?? '') : $body));

            if (str_contains($apiMessage, 'tool') || str_contains($apiMessage, 'function')) {
                Log::warning('Groq model rejected tools, retrying without tools', ['message' => $apiMessage]);

                return null;
            }
        }

        if ($status === 401 || $status === 403) {
            Log::error('Groq auth failed', ['status' => $status]);

            throw new \RuntimeException('GROQ_API_KEY ghalat hai ya expire ho gayi. .env check karein.');
        }

        if ($status === 429) {
            throw new \RuntimeException('Free limit poori ho gayi (Groq: 1000 requests/day). Thori dair baad try karein.');
        }

        if ($status >= 400) {
            $apiMessage = is_array($data) ? ($data['error']['message'] ?? null) : null;
            Log::error('Groq error response', ['status' => $status, 'message' => $apiMessage]);

            throw new \RuntimeException($apiMessage
                ? 'Groq error: ' . $apiMessage
                : 'AI service ne error diya (HTTP ' . $status . '). Model ya key check karein.');
        }

        return is_array($data) ? $data : [];
    }
}
