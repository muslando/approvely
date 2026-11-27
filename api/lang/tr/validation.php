<?php

/*
 * Turkish validation messages for the rules the API uses. Anything not listed
 * falls back to Laravel's English defaults (fallback_locale).
 */
return [
    'array' => ':Attribute bir liste olmalı.',
    'boolean' => ':Attribute doğru ya da yanlış olmalı.',
    'date' => ':Attribute geçerli bir tarih olmalı.',
    'date_format' => ':Attribute geçerli bir tarih olmalı.',
    'email' => ':Attribute geçerli bir e-posta adresi olmalı.',
    'enum' => 'Seçilen :attribute geçersiz.',
    'exists' => 'Seçilen :attribute geçersiz.',
    'image' => ':Attribute bir görsel olmalı.',
    'in' => 'Seçilen :attribute geçersiz.',
    'integer' => ':Attribute bir tam sayı olmalı.',
    'max' => [
        'array' => ':Attribute en fazla :max öğe içerebilir.',
        'file' => ':Attribute en fazla :max kilobayt olabilir.',
        'numeric' => ':Attribute en fazla :max olabilir.',
        'string' => ':Attribute en fazla :max karakter olabilir.',
    ],
    'min' => [
        'array' => ':Attribute en az :min öğe içermeli.',
        'file' => ':Attribute en az :min kilobayt olmalı.',
        'numeric' => ':Attribute en az :min olmalı.',
        'string' => ':Attribute en az :min karakter olmalı.',
    ],
    'prohibited' => ':Attribute bu durumda değiştirilemez.',
    'required' => ':Attribute zorunlu.',
    'required_without' => ':Values boşsa :attribute zorunlu.',
    'required_without_all' => ':Values alanlarının hiçbiri yoksa :attribute zorunlu.',
    'string' => ':Attribute metin olmalı.',
    'unique' => 'Bu :attribute zaten kullanılıyor.',
    'url' => ':Attribute geçerli bir bağlantı olmalı.',

    'attributes' => [
        'account_manager_id' => 'sorumlu',
        'assignee_id' => 'sorumlu',
        'avatar_url' => 'profil görseli bağlantısı',
        'body' => 'metin',
        'brief' => 'brief',
        'contact_email' => 'iletişim e-postası',
        'customer_id' => 'müşteri',
        'due_date' => 'teslim tarihi',
        'email' => 'e-posta',
        'image' => 'görsel',
        'image_prompt' => 'görsel promptu',
        'name' => 'ad',
        'note' => 'not',
        'password' => 'parola',
        'prompt' => 'prompt',
        'purpose' => 'amaç',
        'role' => 'rol',
        'title' => 'başlık',
        'to' => 'hedef durum',
        'tone' => 'ton',
        'type' => 'kanal',
    ],
];
