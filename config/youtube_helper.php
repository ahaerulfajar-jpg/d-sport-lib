<?php

function youtube_video_id(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }

    $parts = parse_url($url);
    if (!$parts || empty($parts['host'])) {
        return '';
    }

    $host = strtolower($parts['host']);
    $host = preg_replace('/^www\./', '', $host);

    if ($host === 'youtu.be') {
        return trim($parts['path'] ?? '', '/');
    }

    if (in_array($host, ['youtube.com', 'm.youtube.com', 'music.youtube.com'], true)) {
        $path = trim($parts['path'] ?? '', '/');

        if ($path === 'watch') {
            parse_str($parts['query'] ?? '', $query);
            return trim($query['v'] ?? '');
        }

        foreach (['embed/', 'shorts/', 'live/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return trim(substr($path, strlen($prefix)), '/');
            }
        }
    }

    return '';
}

function youtube_canonical_url(string $url): string
{
    $id = youtube_video_id($url);
    return $id !== '' ? 'https://www.youtube.com/watch?v=' . rawurlencode($id) : '';
}

function youtube_embed_url(string $url): string
{
    $id = youtube_video_id($url);
    return $id !== '' ? 'https://www.youtube.com/embed/' . rawurlencode($id) . '?rel=0' : '';
}

function youtube_thumbnail_url(string $url): string
{
    $id = youtube_video_id($url);
    return $id !== '' ? 'https://img.youtube.com/vi/' . rawurlencode($id) . '/hqdefault.jpg' : '';
}
?>