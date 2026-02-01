<?php

function humanBytes(int $bytes): string {
  if ($bytes < 1024) return $bytes . " B";
  if ($bytes < 1024*1024) return round($bytes/1024, 1) . " KB";
  if ($bytes < 1024*1024*1024) return round($bytes/(1024*1024), 1) . " MB";
  return round($bytes/(1024*1024*1024), 2) . " GB";
}

function parseDeliveries(string $notes): array {
  $notes = (string)$notes;
  if (trim($notes) === '') return [];

  $parts = preg_split("/\\n\\s*--- Delivery ---\\s*\\n/", $notes);
  if (!$parts || count($parts) < 2) return [];

  array_shift($parts);

  $deliveries = [];
  foreach ($parts as $block) {
    $d = [
      'delivered_at' => '',
      'message' => '',
      'notes' => '',
      'files' => []
    ];

    if (preg_match("/Delivered at:\\s*(.+)/", $block, $m)) {
      $d['delivered_at'] = trim($m[1]);
    }

    if (preg_match("/Message:\\s*(.+)/", $block, $m)) {
      $d['message'] = trim($m[1]);
    }

    if (preg_match("/Notes:\\s*(.+)/", $block, $m)) {
      $d['notes'] = trim($m[1]);
    }

    if (preg_match("/Files:\\s*(.*)$/s", $block, $m)) {
      $lines = preg_split("/\\r?\\n/", trim($m[1]));
      foreach ($lines as $ln) {
        $ln = trim(preg_replace('/^-\\s*/', '', $ln));
        if ($ln === '') continue;

        if (preg_match('/^(.*?)\\s*=>\\s*(uploads\\/orders\\/[^\\s]+)(?:\\s*\\((\\d+)\\s*bytes\\))?$/', $ln, $mm)) {
          $d['files'][] = [
            'original' => trim($mm[1]),
            'path'     => trim($mm[2]),
            'bytes'    => isset($mm[3]) ? (int)$mm[3] : 0
          ];
        }
      }
    }

    $deliveries[] = $d;
  }

  return $deliveries;
}

function isSafeDeliverablePath(string $orderId, string $relPath): bool {
  $prefix = "uploads/orders/" . $orderId . "/deliverables/";
  return strpos($relPath, $prefix) === 0 && strpos($relPath, '..') === false;
}

/* =========================
   Revisions helpers (stored as text blocks in deliverable_notes)
========================= */

function parseRevisions(string $notes): array {
  $notes = (string)$notes;
  if (trim($notes) === '') return [];

  $parts = preg_split("/\\n\\s*--- Revision ---\\s*\\n/", $notes);
  if (!$parts || count($parts) < 2) return [];

  array_shift($parts);

  $revs = [];
  foreach ($parts as $block) {
    $r = [
      'no' => '',
      'requested_at' => '',
      'description' => '',
      'status' => 'New',
      'response' => '',
      'responded_at' => '',
    ];

    if (preg_match("/Request #:\\s*(.+)/", $block, $m)) $r['no'] = trim($m[1]);
    if (preg_match("/Requested at:\\s*(.+)/", $block, $m)) $r['requested_at'] = trim($m[1]);

    // Description multi-line until Status:
    if (preg_match("/Description:\\s*(.*)\\nStatus:/s", $block, $m)) {
      $r['description'] = trim($m[1]);
    } else if (preg_match("/Description:\\s*(.*)$/s", $block, $m)) {
      $r['description'] = trim($m[1]);
    }

    if (preg_match("/Status:\\s*(.+)/", $block, $m)) $r['status'] = trim($m[1]);

    // Response multi-line until Responded at:
    if (preg_match("/Response:\\s*(.*)\\nResponded at:/s", $block, $m)) {
      $r['response'] = trim($m[1]);
    } else if (preg_match("/Response:\\s*(.*)$/s", $block, $m)) {
      $r['response'] = trim($m[1]);
    }

    if (preg_match("/Responded at:\\s*(.+)/", $block, $m)) $r['responded_at'] = trim($m[1]);

    $revs[] = $r;
  }

  return $revs;
}

function revisionStats(array $revisions): array {
  $total = count($revisions);
  $accepted = $rejected = $pending = 0;

  foreach ($revisions as $r) {
    $s = strtolower(trim((string)($r['status'] ?? 'new')));
    if ($s === 'accepted') $accepted++;
    else if ($s === 'rejected') $rejected++;
    else $pending++; // New
  }

  return [
    'total' => $total,
    'accepted' => $accepted,
    'rejected' => $rejected,
    'pending' => $pending,
    'used' => $accepted + $rejected, // ONLY responses count
  ];
}

function buildRevisionBlock(array $r): string {
  $no = trim((string)($r['no'] ?? ''));
  $requested = trim((string)($r['requested_at'] ?? ''));
  $desc = trim((string)($r['description'] ?? ''));
  $status = trim((string)($r['status'] ?? 'New'));
  $resp = trim((string)($r['response'] ?? ''));
  $responded = trim((string)($r['responded_at'] ?? ''));

  return
"\n--- Revision ---\n" .
"Request #: {$no}\n" .
"Requested at: {$requested}\n" .
"Description: {$desc}\n" .
"Status: {$status}\n" .
"Response: {$resp}\n" .
"Responded at: {$responded}\n";
}

function appendRevisionToNotes(string $notes, array $rev): string {
  $notes = (string)$notes;
  $notes = rtrim($notes);
  return $notes . buildRevisionBlock($rev);
}
