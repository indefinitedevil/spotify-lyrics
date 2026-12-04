<?php

/**
 * @var SpotifyWebAPI\SpotifyWebAPI $spotifyApi
 */

require 'inc/autoload.php';

$playlistId = $_ENV['SPOTIFY_PLAYLIST_ID'];
$playlist = $spotifyApi->getPlaylist($playlistId, [
    'fields' => 'name,items(items(item.name,item.artists(name)))',
]);
$playlistName = $playlist->name;
echo $playlistName . '<br><br>';
$playlistItems = $playlist->items->items;

define('LYRIC_SEARCH_URL', 'https://lrclib.net/api/search?');
$userAgent = 'Spotify Lyrics v0.1 (https://github.com/indefinitedevil/spotify-lyrics.git)';
$ch = curl_init();
curl_setopt($ch, CURLOPT_USERAGENT, $userAgent);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
$limit = 5;
$count = 1;
$lyricData = [];
foreach ($playlistItems as $item) {
    $artists = [];
    foreach ($item->item->artists as $artist) {
        $artists[] = $artist->name;
    }
    $lyricData[$count++]= [
        'name' => $item->item->name,
        'artists' => implode(', ', $artists),
        'firstLyric' => findLyric($ch, $item->item->name, $artists)
    ];
}
curl_close($ch);

foreach ($lyricData as $key => $lyric) {
    echo $key . '. ' . $lyric['firstLyric'] . '<br>';
}
echo '<br>';
foreach ($lyricData as $key => $lyric) {
    echo $key . '. ' . $lyric['name'] . ' - ' . $lyric['artists'] . '<br>';
}

function getCurlResponseHeaders(string $result, CurlHandle $ch): array {
    $headersString = substr($result, 0, curl_getinfo($ch, CURLINFO_HEADER_SIZE));
    $headersLines = array_values(array_filter(explode(PHP_EOL, $headersString), fn($l) => preg_match('/^[A-Za-z0-9\-]+:/', $l)));
    return array_combine(array_map(fn($h) => substr($h, 0, strpos($h, ":")), $headersLines),
        array_map(fn($h) => trim(substr($h, strpos($h, ":") + 1)), $headersLines));
}

function findLyric($ch, $trackName, $artists) {
    foreach ($artists as $artist) {
        $search = [
            'track_name' => $trackName,
            'artist_name' => $artist,
        ];
        if ($lyric = getLyrics($ch, $search)) {
            return $lyric;
        }
    }
    if ($lyric = getLyrics($ch, ['track_name' => $trackName])) {
        return $lyric;
    }
    return 'No lyrics found';
}

function getLyrics($ch, $search) {
    curl_setopt($ch, CURLOPT_URL, LYRIC_SEARCH_URL . http_build_query($search));
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    while ($httpCode == 429) {
        $headers = getCurlResponseHeaders($response, $ch);
        $retryAfter = (int)$headers['retry-after'];
        sleep(ceil($retryAfter * 1.3));
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    }
    $body = json_decode(substr($response, $headerSize), true);
    if (!empty($body)) {
        foreach ($body as $result) {
            if ($result['plainLyrics']) {
                return explode("\n", $result['plainLyrics'])[0];
            }
        }
    }
    return null;
}