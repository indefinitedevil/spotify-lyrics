<?php

require 'inc/autoload.php';

/**
 * @var SpotifyWebAPI\Session $spotifySession
 */

// Request an access token using the code from Spotify
$spotifySession->requestAccessToken($_GET['code']);

$accessToken = $spotifySession->getAccessToken();
$refreshToken = $spotifySession->getRefreshToken();
$tokenExpiry = $spotifySession->getTokenExpiration();

// Store the access and refresh tokens somewhere. In a session for example
$_SESSION['spotify_access_token'] = $accessToken;
$_SESSION['spotify_refresh_token'] = $refreshToken;
$_SESSION['spotify_token_expiry'] = $tokenExpiry;

// Send the user along and fetch some data!
header('Location: /');
die();
