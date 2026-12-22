<?php

return ['trusted_proxies' => array_filter(explode(',', env('TRUSTED_PROXIES', '')))];
