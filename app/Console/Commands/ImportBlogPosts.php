<?php

namespace App\Console\Commands;

use App\Models\BlogPost;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ImportBlogPosts extends Command
{
    protected $signature = 'blog:import {--path=resources/posts : Directory containing markdown files}';
    protected $description = 'Import blog posts from markdown files with YAML front matter';

    public function handle()
    {
        $path = base_path($this->option('path'));

        if (!is_dir($path)) {
            $this->error("Directory not found: {$path}");
            return 1;
        }

        $files = glob($path . '/*.md');

        if (empty($files)) {
            $this->warn('No markdown files found in ' . $path);
            return 0;
        }

        $imported = 0;
        $skipped = 0;

        foreach ($files as $file) {
            $result = $this->importPost($file);
            if ($result) {
                $imported++;
            } else {
                $skipped++;
            }
        }

        $this->info("Imported: {$imported}, Skipped: {$skipped}");
        return 0;
    }

    private function importPost(string $file): bool
    {
        $content = file_get_contents($file);
        $parsed = $this->parseFrontMatter($content);

        if (!$parsed) {
            $this->warn("Could not parse front matter in: " . basename($file));
            return false;
        }

        $data = $parsed['frontMatter'];
        $body = $parsed['body'];

        if (empty($data['title'])) {
            $this->warn("Missing title in: " . basename($file));
            return false;
        }

        $slug = $data['slug'] ?? Str::slug($data['title']);

        if (BlogPost::where('slug', $slug)->exists()) {
            if (!$this->confirm("Post with slug '{$slug}' already exists. Update it?")) {
                return false;
            }
            $post = BlogPost::where('slug', $slug)->first();
        } else {
            $post = new BlogPost();
        }

        $post->title = $data['title'];
        $post->slug = $slug;
        $post->excerpt = $data['excerpt'] ?? null;
        $post->body = $body;
        $post->cover_image = $data['cover_image'] ?? null;
        $post->meta_title = $data['meta_title'] ?? $data['title'];
        $post->meta_description = $data['meta_description'] ?? null;
        $post->status = $data['status'] ?? 'draft';
        $post->published_at = isset($data['published_at']) ? new \DateTime($data['published_at']) : null;

        $post->save();

        $this->info("Imported: {$post->title}");
        return true;
    }

    private function parseFrontMatter(string $content): ?array
    {
        if (!preg_match('/^---\s*\n(.*?)\n---\s*\n(.*)$/s', $content, $matches)) {
            return null;
        }

        $frontMatter = [];
        $lines = explode("\n", trim($matches[1]));

        foreach ($lines as $line) {
            if (preg_match('/^(\w+):\s*(.+)$/', $line, $match)) {
                $key = $match[1];
                $value = trim($match[2], ' "\'');
                $frontMatter[$key] = $value;
            }
        }

        return [
            'frontMatter' => $frontMatter,
            'body' => trim($matches[2])
        ];
    }
}
