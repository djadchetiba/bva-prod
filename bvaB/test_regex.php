<?php
$appPhp = "        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',";
echo preg_replace("/\s*apiPrefix:\s*'',/", "", $appPhp);
