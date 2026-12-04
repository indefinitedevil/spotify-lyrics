<?php

$spotifySession = new SpotifyWebAPI\Session(
    $_ENV['SPOTIFY_CLIENT_ID'],
    $_ENV['SPOTIFY_CLIENT_SECRET'],
    $_ENV['SPOTIFY_REDIRECT_URI']
);

if (empty($_GET['code']) && empty($_SESSION['spotify_access_token'])) {
    spotify_auth($spotifySession);
} else if (time() > $_SESSION['spotify_token_expiry']) {
    echo 'Refreshing token';die();
} else if (empty($_GET['code'])) {
    $spotifyApi = new SpotifyWebAPI\SpotifyWebAPI();
    $spotifyApi->setAccessToken($_SESSION['spotify_access_token']);
}

function spotify_auth($spotifySession) {
    $state = $spotifySession->generateState();
    $_SESSION['spotify_state'] = $state;
    $options = [
        'scope' => [
            'playlist-read-private',
            'user-read-private',
        ],
        'state' => $state,
    ];

    header('Location: ' . $spotifySession->getAuthorizeUrl($options));
    die();
}