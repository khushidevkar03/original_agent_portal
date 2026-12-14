<?php
$config = array('key' => getenv('OPENAI_API_KEY') ?: '', 'model' => getenv('OPENAI_MMT_SCAN_MODEL') ?: 'gpt-4o');
$aiConfigFile = dirname(__DIR__) . '/config/autoload/ai.local.php';
if (is_readable($aiConfigFile)) {
    $aiConfig = include $aiConfigFile;
    if (is_array($aiConfig) && isset($aiConfig['ai_agent'])) {
        $agent = $aiConfig['ai_agent'];
        if (!empty($agent['openai_api_key'])) {
            $config['key'] = $agent['openai_api_key'];
        }
        if (!empty($agent['vision_model'])) {
            $config['model'] = $agent['vision_model'];
        } elseif (!empty($agent['model'])) {
            $config['model'] = $agent['model'];
        }
    }
}
$mmtConfigFile = dirname(__DIR__) . '/config/autoload/mmt-browser.local.php';
if (is_readable($mmtConfigFile)) {
    $mmtConfig = include $mmtConfigFile;
    if (is_array($mmtConfig)) {
        if (!empty($mmtConfig['proxy']) && is_string($mmtConfig['proxy'])) {
            $config['proxy'] = trim($mmtConfig['proxy']);
        }
        if (!empty($mmtConfig['proxy_username']) && is_string($mmtConfig['proxy_username'])) {
            $config['proxy_username'] = (string) $mmtConfig['proxy_username'];
        }
        if (!empty($mmtConfig['proxy_password']) && is_string($mmtConfig['proxy_password'])) {
            $config['proxy_password'] = (string) $mmtConfig['proxy_password'];
        }
    }
}
echo json_encode($config);

