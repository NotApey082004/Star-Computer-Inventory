<?php
// pusher_config.php
require_once __DIR__ . '/vendor/autoload.php';
require_once 'load_env.php';

use Pusher\Pusher;

$app_id = getenv('PUSHER_APP_ID');
$app_key = getenv('PUSHER_KEY');
$app_secret = getenv('PUSHER_SECRET');
$app_cluster = getenv('PUSHER_CLUSTER');

$pusher = null;
if ($app_id && $app_key && $app_secret && $app_cluster) {
    try {
        $pusher = new Pusher($app_key, $app_secret, $app_id, ['cluster' => $app_cluster]);
    } catch (Exception $e) {
        error_log("Pusher init error: " . $e->getMessage());
    }
}

function triggerInventoryUpdate($action, $part_name = '', $quantity = null, $additional = '') {
    global $pusher;
    if (!$pusher) return;

    $data = [
        'action' => $action,
        'part_name' => $part_name,
        'quantity' => $quantity,
        'timestamp' => date('Y-m-d H:i:s'),
        'message' => ''
    ];

    switch ($action) {
        case 'add':
            $data['message'] = "➕ New part added: $part_name";
            break;
        case 'edit':
            $data['message'] = "✏️ Part updated: $part_name";
            break;
        case 'delete':
            $data['message'] = "🗑️ Part deleted: $part_name";
            break;
        case 'stock_in':
            $data['message'] = "📥 Stock IN: +$quantity x $part_name ($additional)";
            break;
        case 'stock_out':
            $data['message'] = "📤 Stock OUT: -$quantity x $part_name ($additional)";
            break;
        case 'bulk':
            $data['message'] = "📦 Bulk update completed";
            break;
        case 'low_stock':
            $data['message'] = "⚠️ LOW STOCK ALERT: $part_name has only $quantity units left!";
            break;
    }

    $pusher->trigger(getenv('PUSHER_CHANNEL'), getenv('PUSHER_EVENT'), $data);
}
?>