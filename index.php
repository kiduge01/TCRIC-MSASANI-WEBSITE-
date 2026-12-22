<?php
/** Normally .htaccess opens the website in "public" and this file never runs. It helps when .htaccess is missing or switched off. */
if (!str_contains((string) @file_get_contents(__DIR__ . '/.htaccess'), 'BEGIN TCRIC')) {
    http_response_code(503);
    exit('The website rules are missing from the file .htaccess. In cPanel > File Manager > Settings, tick "Show Hidden Files", then upload the .htaccess of the website next to this file.');
}
header('Location: public/');
