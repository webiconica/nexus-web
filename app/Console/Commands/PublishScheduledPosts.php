<?php

namespace App\Console\Commands;

use App\Models\Post;
use Illuminate\Console\Command;

class PublishScheduledPosts extends Command
{
    protected $signature = 'blog:publish-scheduled';
    protected $description = 'Publica automáticamente los artículos de blog cuya fecha programada ya se cumplió.';

    public function handle(): int
    {
        $posts = Post::withoutGlobalScope('tenant')
            ->where('is_published', false)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->get();

        $count = 0;

        foreach ($posts as $post) {
            $post->update(['is_published' => true]);
            $count++;
        }

        $this->info("Artículos programados publicados: {$count}");

        return self::SUCCESS;
    }
}