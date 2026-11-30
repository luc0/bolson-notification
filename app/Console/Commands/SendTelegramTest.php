<?php

namespace App\Console\Commands;

use App\Domains\Members\Models\User;
use App\Domains\Subscriptions\Models\Subscriber;
use App\Integrations\Telegram\TelegramClient;
use Illuminate\Console\Command;

class SendTelegramTest extends Command
{
    protected $signature = 'telegram:send-test
        {member : Phone (as registered), alias ("Coihue 4821", shown in the profile) or id of the member}
        {message=🔔 Mensaje de prueba de Techito. Si lo ves, los avisos por Telegram funcionan. : Text to send}';

    protected $description = 'Sends a test Telegram message to the member with this phone, alias or id (needs the chat linked from the profile).';

    public function handle(TelegramClient $telegram): int
    {
        if (! $telegram->isConfigured()) {
            $this->error('Telegram is not configured (TELEGRAM_BOT_TOKEN / TELEGRAM_BOT_USERNAME).');

            return self::FAILURE;
        }

        $user = User::findByReference($this->argument('member'));
        if ($user === null) {
            $this->error("No member with phone, alias or id {$this->argument('member')}.");

            return self::FAILURE;
        }

        $chatId = Subscriber::where('user_id', $user->id)->value('telegram_chat_id');
        if ($chatId === null) {
            $this->error('This member has not linked Telegram: they have to tap "Conectar Telegram" in the profile first.');

            return self::FAILURE;
        }

        $response = $telegram->sendMessage($chatId, $this->argument('message'));
        if (! $response->successful()) {
            $this->error('Telegram rejected the message: '.$response->body());

            return self::FAILURE;
        }

        $this->info("Sent to {$user->reference()} (chat {$chatId}).");

        return self::SUCCESS;
    }
}
