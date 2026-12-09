<?php
// Заказы в data/orders.json: их пишут форма заказа (order-save.php) и чат-бот, читает админка.

// Добавляет заказ в начало списка и возвращает его номер; null — не удалось записать.
// Пишем с блокировкой — заказы могут прийти одновременно.
function order_add(array $order): ?string
{
    $order = ['id' => '', 'created' => time(), 'status' => 'new'] + $order;

    // Номер выбираем под блокировкой и проверяем, что такого ещё нет: при совпадении
    // админка удалила бы оба заказа с одним номером.
    $ok = orders_update(function (array $orders) use (&$order) {
        $used = array_flip(array_column($orders, 'id'));
        do $order['id'] = date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        while (isset($used[$order['id']]));
        array_unshift($orders, $order);
        return array_slice($orders, 0, 2000);
    });
    return $ok ? $order['id'] : null;
}

// Меняет список заказов под блокировкой файла: так пишут и форма заказа, и бот, и админка,
// поэтому заказ, пришедший в ту же секунду, когда менеджер меняет статус, не пропадёт.
// Файл переписывается на месте (а не подменой), чтобы блокировка работала у всех.
// Если данные не удалось закодировать, файл не трогаем — раньше он мог стать пустым.
function orders_update(callable $fn): bool
{
    $file = __DIR__ . '/../data/orders.json';
    @mkdir(dirname($file), 0775, true);
    $fh = @fopen($file, 'c+');
    if (!$fh) return false;
    flock($fh, LOCK_EX);
    $data = json_decode((string)stream_get_contents($fh), true);
    $orders = is_array($data['orders'] ?? null) ? $data['orders'] : [];
    $json = json_encode(['orders' => array_values($fn($orders)), 'updated' => date('Y-m-d H:i')],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
    $ok = $json !== false;
    if ($ok) {
        ftruncate($fh, 0);
        rewind($fh);
        $ok = fwrite($fh, $json) === strlen($json);
        fflush($fh);
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

// Фото заказа — только наши загрузки (/uploads/designs/design-…jpg на нашем домене):
// в админке они становятся ссылками и картинками, чужой адрес туда не пускаем
function own_photo_url(string $u): bool
{
    $hosts = array_filter([
        strtolower((string)parse_url(CANON_HOST, PHP_URL_HOST)),
        strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''))),
    ]);
    if (!preg_match('~^https?://([a-z0-9.-]+)(?::\d+)?/uploads/designs/design-\d{8}-[0-9a-f]{16}\.jpg$~i', $u, $m)) return false;
    return in_array(strtolower($m[1]), $hosts, true);
}
