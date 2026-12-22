<?php

declare(strict_types=1);

namespace Plandalf\SyliusPlugin;

use Doctrine\DBAL\Connection;

final readonly class Store
{
    public function __construct(private Connection $db)
    {
    }

    /** @return array<int, string> */
    public function channels(): array
    {
        $channels = [];
        foreach ($this->db->fetchAllKeyValue('SELECT id, name FROM sylius_channel ORDER BY id') as $id => $name) {
            if (is_string($name)) {
                $channels[(int) $id] = $name;
            }
        }

        return $channels;
    }

    /** @return array<int|string, array<string, string|bool>> */
    public function read(int $channel): array
    {
        $rows = [];
        foreach ($this->db->fetchAllKeyValue('SELECT slot, payload FROM plandalf_element WHERE channel_id = ? ORDER BY slot', [$channel]) as $key => $json) {
            if (!is_string($json)) {
                continue;
            }
            /** @var array<string, string|bool> $data */
            $data = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);
            $rows[$key] = $data;
        }

        return $rows;
    }

    /** @param array<string, string|bool>|null $data */
    public function save(int $channel, string $id, ?array $data): void
    {
        $key = ['channel_id' => $channel, 'slot' => $id];
        if ($data === null) {
            $this->db->delete('plandalf_element', $key);

            return;
        }
        $value = ['payload' => json_encode($data, \JSON_THROW_ON_ERROR)];
        if ($this->db->fetchOne('SELECT 1 FROM plandalf_element WHERE channel_id = ? AND slot = ?', [$channel, $id])) {
            $this->db->update('plandalf_element', $value, $key);
        } else {
            $this->db->insert('plandalf_element', $key + $value);
        }
    }
}
