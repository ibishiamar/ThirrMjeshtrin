<?php
declare(strict_types=1);

/** Delete a listing and its dependent records, returning its stored image names. */
function deleteArtisanListing(PDO $pdo, int $listingId, ?int $ownerId = null): ?array
{
    $sql = 'SELECT id, user_id, photo, logo FROM artisan_profiles WHERE id = ?';
    $params = [$listingId];
    if ($ownerId !== null) {
        $sql .= ' AND user_id = ?';
        $params[] = $ownerId;
    }
    $stmt = $pdo->prepare($sql . ' LIMIT 1');
    $stmt->execute($params);
    $listing = $stmt->fetch();
    if (!$listing) return null;

    $stmt = $pdo->prepare('SELECT image_path FROM listing_images WHERE listing_id = ?');
    $stmt->execute([$listingId]);
    $files = array_values(array_unique(array_filter(array_merge(
        [$listing['photo'] ?? null, $listing['logo'] ?? null],
        $stmt->fetchAll(PDO::FETCH_COLUMN)
    ), static fn($file) => is_string($file) && $file !== '')));

    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM reviews WHERE artisan_id = ?')->execute([$listingId]);
        $pdo->prepare('DELETE FROM artisan_events WHERE artisan_id = ?')->execute([$listingId]);
        $pdo->prepare('DELETE FROM listing_images WHERE listing_id = ?')->execute([$listingId]);
        $pdo->prepare('DELETE FROM artisan_profiles WHERE id = ?')->execute([$listingId]);
        if ($ownsTransaction) $pdo->commit();
    } catch (Throwable $e) {
        if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    if ($ownsTransaction) deleteListingFiles($files);
    return $files;
}

function deleteListingFiles(array $files): void
{
    $uploadRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
    foreach (array_unique($files) as $file) {
        if (!is_string($file) || $file === '') continue;
        $path = $uploadRoot . basename($file);
        if (is_file($path)) @unlink($path);
    }
}
