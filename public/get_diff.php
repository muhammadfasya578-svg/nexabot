<?php
header('Content-Type: text/plain');
echo shell_exec('git -c safe.directory=/var/www/html diff resources/views/dashboard/broadcast/create.blade.php 2>&1');
unlink(__FILE__);
