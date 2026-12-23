<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
$closed = 'Disallow: ' . url('tcadmin/') . "\nDisallow: " . url('search') . "\n";
// AI services, by the names in their own documentation: ChatGPT, Claude, Perplexity and Gemini.
// A service that finds its name here reads only these lines, so the closed folders are repeated.
$ai = ['OAI-SearchBot', 'ChatGPT-User', 'GPTBot', 'Claude-SearchBot', 'Claude-User', 'ClaudeBot', 'PerplexityBot', 'Perplexity-User', 'Google-Extended'];
echo "# Everyone may read this website, except the admin and the search page\nUser-agent: *\n$closed\n"
    . "# AI search and assistants are welcome\nUser-agent: " . implode("\nUser-agent: ", $ai) . "\nAllow: " . url('') . "\n$closed\n"
    . 'Sitemap: ' . abs_url('sitemap.xml') . "\n";
