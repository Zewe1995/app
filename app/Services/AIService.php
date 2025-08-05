<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\AIRequest;
use App\Models\User;
use App\Models\Conversation;

class AIService
{
    private array $services;

    public function __construct()
    {
        $this->services = config('ai-services');
    }

    /**
     * Process AI request
     */
    public function processRequest(User $user, Conversation $conversation, array $messageData, string $serviceType = 'openai'): ?AIRequest
    {
        $aiRequest = AIRequest::create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'service_type' => $serviceType,
            'request_type' => $this->detectRequestType($messageData),
            'input_data' => $messageData,
            'status' => 'processing'
        ]);

        try {
            $result = match($serviceType) {
                'openai' => $this->processOpenAI($aiRequest),
                'claude' => $this->processClaude($aiRequest),
                'gemini' => $this->processGemini($aiRequest),
                'stability' => $this->processStabilityAI($aiRequest),
                default => throw new \Exception("Unsupported AI service: {$serviceType}")
            };

            $aiRequest->update([
                'output_data' => $result,
                'status' => 'completed',
                'processed_at' => now()
            ]);

            return $aiRequest;

        } catch (\Exception $e) {
            Log::error('AI Processing Error', [
                'user_id' => $user->id,
                'service' => $serviceType,
                'error' => $e->getMessage()
            ]);

            $aiRequest->update([
                'status' => 'failed',
                'error_message' => $e->getMessage()
            ]);

            return null;
        }
    }

    /**
     * Process OpenAI request
     */
    private function processOpenAI(AIRequest $request): array
    {
        $config = $this->services['openai'];
        $inputData = $request->input_data;

        if ($request->request_type === 'text') {
            return $this->processOpenAIText($inputData, $config);
        } elseif ($request->request_type === 'image') {
            return $this->processOpenAIImage($inputData, $config);
        }

        throw new \Exception('Unsupported request type for OpenAI');
    }

    /**
     * Process OpenAI text request
     */
    private function processOpenAIText(array $inputData, array $config): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => 'شما یک دستیار هوشمند هستید که به زبان فارسی پاسخ می‌دهید.'
            ],
            [
                'role' => 'user',
                'content' => $inputData['text']
            ]
        ];

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $config['api_key'],
            'Content-Type' => 'application/json'
        ])->post($config['endpoints']['chat'], [
            'model' => $config['models']['text'],
            'messages' => $messages,
            'max_tokens' => 1000,
            'temperature' => 0.7
        ]);

        if (!$response->successful()) {
            throw new \Exception('OpenAI API error: ' . $response->body());
        }

        $data = $response->json();

        return [
            'type' => 'text',
            'content' => $data['choices'][0]['message']['content'],
            'model' => $data['model'],
            'tokens_used' => $data['usage']['total_tokens'] ?? 0
        ];
    }

    /**
     * Process OpenAI image generation
     */
    private function processOpenAIImage(array $inputData, array $config): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $config['api_key'],
            'Content-Type' => 'application/json'
        ])->post($config['endpoints']['image'], [
            'model' => $config['models']['image'],
            'prompt' => $inputData['text'],
            'n' => 1,
            'size' => '1024x1024',
            'quality' => 'standard'
        ]);

        if (!$response->successful()) {
            throw new \Exception('OpenAI Image API error: ' . $response->body());
        }

        $data = $response->json();

        return [
            'type' => 'image',
            'url' => $data['data'][0]['url'],
            'model' => 'dall-e-3'
        ];
    }

    /**
     * Process Claude request
     */
    private function processClaude(AIRequest $request): array
    {
        $config = $this->services['claude'];
        $inputData = $request->input_data;

        $response = Http::withHeaders([
            'x-api-key' => $config['api_key'],
            'Content-Type' => 'application/json',
            'anthropic-version' => '2023-06-01'
        ])->post($config['endpoints']['messages'], [
            'model' => $config['models']['text'],
            'max_tokens' => 1000,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $inputData['text']
                ]
            ]
        ]);

        if (!$response->successful()) {
            throw new \Exception('Claude API error: ' . $response->body());
        }

        $data = $response->json();

        return [
            'type' => 'text',
            'content' => $data['content'][0]['text'],
            'model' => $data['model'],
            'tokens_used' => $data['usage']['output_tokens'] ?? 0
        ];
    }

    /**
     * Process Gemini request
     */
    private function processGemini(AIRequest $request): array
    {
        $config = $this->services['gemini'];
        $inputData = $request->input_data;

        $response = Http::post($config['endpoints']['generate'] . '?key=' . $config['api_key'], [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $inputData['text']]
                    ]
                ]
            ]
        ]);

        if (!$response->successful()) {
            throw new \Exception('Gemini API error: ' . $response->body());
        }

        $data = $response->json();

        return [
            'type' => 'text',
            'content' => $data['candidates'][0]['content']['parts'][0]['text'],
            'model' => 'gemini-pro'
        ];
    }

    /**
     * Process Stability AI request
     */
    private function processStabilityAI(AIRequest $request): array
    {
        $config = $this->services['stability'];
        $inputData = $request->input_data;

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $config['api_key'],
            'Accept' => 'application/json'
        ])->asMultipart()->post($config['endpoints']['generate'], [
            'text_prompts[0][text]' => $inputData['text'],
            'cfg_scale' => 7,
            'height' => 1024,
            'width' => 1024,
            'samples' => 1,
            'steps' => 30
        ]);

        if (!$response->successful()) {
            throw new \Exception('Stability AI error: ' . $response->body());
        }

        $data = $response->json();

        // Save base64 image to storage
        $imageData = base64_decode($data['artifacts'][0]['base64']);
        $filename = 'ai_images/' . uniqid() . '.png';
        \Storage::disk('public')->put($filename, $imageData);

        return [
            'type' => 'image',
            'url' => \Storage::disk('public')->url($filename),
            'local_path' => $filename
        ];
    }

    /**
     * Detect request type based on message data
     */
    private function detectRequestType(array $messageData): string
    {
        if (isset($messageData['photo'])) {
            return 'image_analysis';
        } elseif (isset($messageData['voice']) || isset($messageData['audio'])) {
            return 'audio';
        } elseif (isset($messageData['document'])) {
            return 'document';
        } else {
            // Check if text is requesting image generation
            $text = strtolower($messageData['text'] ?? '');
            $imageKeywords = ['تصویر', 'عکس', 'نقاشی', 'طراحی', 'image', 'photo', 'draw', 'generate'];

            foreach ($imageKeywords as $keyword) {
                if (strpos($text, $keyword) !== false) {
                    return 'image_generation';
                }
            }

            return 'text';
        }
    }

    /**
     * Get available AI services
     */
    public function getAvailableServices(): array
    {
        return array_keys($this->services);
    }

    /**
     * Check service availability
     */
    public function isServiceAvailable(string $service): bool
    {
        return isset($this->services[$service]) && !empty($this->services[$service]['api_key']);
    }
}
