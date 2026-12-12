<?php
// api/weather.php - 天气API

require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// 获取用户天气（带缓存）
$weather = getUserWeatherWithCache();

if ($weather && isset($weather['success']) && $weather['success']) {
    echo json_encode([
        'success' => true,
        'location' => $weather['location'],
        'temp' => $weather['temp'],
        'condition' => $weather['condition'],
        'icon' => $weather['icon'],
        'humidity' => $weather['humidity'],
        'wind' => $weather['wind']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'location' => '位置获取失败',
        'temp' => '--°C',
        'condition' => '获取天气失败',
        'icon' => '🌤',
        'humidity' => '--',
        'wind' => '--'
    ]);
}