<?php

return [
    'heading' => 'Game sites',
    'intro' => 'These sites let their games run elsewhere. Open a site, pick a game that supports phones, copy its link as described, then add it.',
    'open' => 'Open site',
    'count' => 'About :count games',
    'link' => 'What the link looks like',
    'note' => 'If you copied an <iframe ...> code, use only the link inside src. Embedding is free under each site\'s terms, which are mostly written for websites, so get written approval for use inside a mobile app before a wide release.',
    'blocked' => 'Do not take links from these sites',
    'blocked_hint' => 'Poki and CrazyGames refuse to run elsewhere, which shows a black screen. GameDistribution requires written approval for apps.',
    'steps' => [
        'gamepix' => 'Open the game page, take its name from the end of the address and put it in place of GAME. Replace SID with your publisher id from partners.gamepix.com.',
        'gamemonetize' => 'Open the game and copy the link that starts with html5.gamemonetize.co from its embed code.',
        'gamearter' => 'Open the game and copy the page address itself from the browser. Avoid games made only for computers.',
        'htmlgames' => 'Press Embed under the game, take the name after game= and put it in place of GAME.',
        'idev' => 'Press the game to see its embed code and copy the link inside src.',
        'onlinegames' => 'Open a game from this list and copy the embed link on its page. Pick games tagged Mobile.',
        'mentogames' => 'Press Embed on your site under the game and copy the link inside src.',
    ],
];
