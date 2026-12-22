<?php
return (require __DIR__ . '/_posts.php')('articles', 'article', 'Articles', 'Article', [
    'by_pastor' => ['label' => 'Written by the senior pastor (shows the pastor\'s name and photo)', 'type' => 'checkbox'],
    'author_name' => ['label' => 'Author, if it is someone else', 'type' => 'text', 'max' => 120],
]);
