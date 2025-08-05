<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AIRequest;
use App\Models\Conversation;

class CleanupOldData extends Command
{
    protected $signature = 'telegram:cleanup {--days=30}';
    protected $description = 'Cleanup old conversations and AI requests';

    public function handle(): int
    {
        $days = $this->option('days');
        $cutoffDate = now()->subDays($days);

        $this->info("Cleaning up data older than {$days} days...");

        // Delete old AI requests
        $deletedRequests = AIRequest::where('created_at', '<', $cutoffDate)->delete();
        $this->info("Deleted {$deletedRequests} old AI requests");

        // Delete old inactive conversations
        $deletedConversations = Conversation::where('last_activity', '<', $cutoffDate)->delete();
        $this->info("Deleted {$deletedConversations} old conversations");

        $this->info('✅ Cleanup completed successfully!');
        return 0;
    }
}
