<?php

return [
	'plex'         => env('IS_PLEX', false),
	'bearer_token' => env('PLEX_BEARER', ''),
	'dealer_id'    => env('PLEX_DEALER_ID'),
	'website_id'   => env('PLEX_WEBSITE_ID'),
];