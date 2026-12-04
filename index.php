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

$lyricSearchUrl = 'https://lrclib.net/api/search?q=';
$userAgent = 'Spotify Lyrics v0.1 (eligos@eligos.me)';
$ch = curl_init();
curl_setopt($ch, CURLOPT_USERAGENT, $userAgent);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
$limit = 5;
$count = 1;
$lyricData = [];
foreach ($playlistItems as $item) {
    $searchTerm = $item->item->name . ' ' . $item->item->artists[0]->name;
    $artists = [];
    foreach ($item->item->artists as $artist) {
        $artists[] = $artist->name;
    }
    $firstLyric = 'No lyrics found';

    curl_setopt($ch, CURLOPT_URL, $lyricSearchUrl . urlencode($searchTerm));
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    while ($httpCode == 429) {
        $headers = getCurlResponseHeaders($response, $ch);
        $retryAfter = (int) $headers['retry-after'];
        sleep(ceil($retryAfter * 1.3));
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    }
    $body = json_decode(substr($response, $headerSize),  true);
    if (!empty($body)) {
        foreach ($body as $result) {
            if ($result['plainLyrics']) {
                $firstLyric = explode("\n", $result['plainLyrics'])[0];
                break;
            }
        }
    }
    $lyricData[$count++]= [
        'name' => $item->item->name,
        'artists' => implode(', ', $artists),
        'firstLyric' => $firstLyric,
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