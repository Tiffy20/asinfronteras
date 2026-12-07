<?php
/**
 * Router script for PHP built-in web server.
 * Handles clean URLs by mapping /page to /page.html and handling redirects.
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Prevent access to router.php itself
if (basename($uri) === 'router.php') {
    header("HTTP/1.1 404 Not Found");
    exit;
}

// 1. If request explicitly ends in .html, redirect to the version without .html (clean URL)
if (preg_match('/\.html$/', $uri)) {
    $new_uri = preg_replace('/\.html$/', '', $uri);
    // Maintain query string if present
    if (!empty($_SERVER['QUERY_STRING'])) {
        $new_uri .= '?' . $_SERVER['QUERY_STRING'];
    }
    header("Location: " . $new_uri, true, 301);
    exit;
}

// 2. If it's a directory or a file that exists directly (e.g. css/style.css, images/logo.png, index.html)
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    // If it's a directory, check if index.html exists inside it
    if (is_dir(__DIR__ . $uri)) {
        if (file_exists(__DIR__ . $uri . '/index.html')) {
            include __DIR__ . $uri . '/index.html';
            exit;
        }
    } else {
        // Let the server serve the static file directly
        return false;
    }
}

// 3. Clean URL routing: if a corresponding .html file exists, serve it
if (file_exists(__DIR__ . $uri . '.html')) {
    // Correctly serve it as HTML
    header("Content-Type: text/html; charset=UTF-8");
    readfile(__DIR__ . $uri . '.html');
    exit;
}

// 4. Handle index/root path
if ($uri === '/' || $uri === '') {
    if (file_exists(__DIR__ . '/index.html')) {
        header("Content-Type: text/html; charset=UTF-8");
        readfile(__DIR__ . '/index.html');
        exit;
    }
}

// Let the server handle any other file types (like .php files, e.g. chat_api.php)
return false;
