<?php

return [

    'errors' => [
        'missing_target' => 'No target configured.',
        'dns' => 'Could not resolve host.',
        'refused' => 'Connection refused.',
        'timeout' => 'Timed out after :seconds s.',
        'ssl' => 'SSL/TLS error: :detail',
        'connection' => 'Connection error: :detail',
        'unexpected' => 'Unexpected error: :detail',
    ],

    'http' => [
        'ok' => 'HTTP :code',
        'unexpected_status' => 'HTTP :code (expected :expected)',
    ],

    'keyword' => [
        'found' => 'Keyword ":keyword" found.',
        'missing' => 'Keyword ":keyword" not found.',
        'forbidden' => 'Keyword ":keyword" should not be present but was found.',
        'absent' => 'Keyword ":keyword" is absent, as expected.',
    ],

    'ping' => [
        'ok' => 'Ping reply in :ms ms.',
        'failed' => 'No ping reply: :detail',
        'unavailable' => 'Ping can not run: process execution (proc_open) is disabled on this server.',
        'binary_missing' => 'Ping command not found: :binary',
    ],

    'tcp' => [
        'ok' => 'Port :port is open.',
        'failed' => 'Could not connect to port :port: :detail',
    ],

    'ssl' => [
        'valid' => 'Certificate valid, :days days left (:date).',
        'expiring' => 'Certificate expires in :days days (:date).',
        'expired' => 'Certificate expired on :date.',
        'failed' => 'Could not read certificate: :detail',
    ],

    'heartbeat' => [
        'received' => 'Heartbeat received.',
        'ok' => 'Last heartbeat at :time.',
        'waiting' => 'Waiting for the first heartbeat.',
        'overdue' => 'Heartbeat overdue (last at :time).',
        'never' => 'No heartbeat received yet.',
    ],

    'degraded' => [
        'slow' => 'Slow response: :ms ms (threshold :threshold ms).',
    ],

    'incident' => [
        'title' => ':name is down',
        'opened' => 'We detected that :name is not responding. Error: :message',
        'resolved' => ':name is operational again. Downtime: :duration.',
    ],

];
