<?php
/**
 * Helper utilities for IDs coming from MongoDB native driver.
 *
 * Your seed/example data (`all_Final_MongoDb.txt`) uses:
 * - cars/customers `_id` as numbers (1,2,3)
 * - rentals `_id` as default MongoDB ObjectId
 *
 * Some pages were forcing all IDs into `new MongoDB\BSON\ObjectId(...)` which breaks
 * when the stored IDs are numeric. These helpers allow numeric IDs and ObjectId IDs.
 */

function toFlexibleMongoId($value) {
    // Handle BSON numeric types returned by MongoDB driver (e.g. Int32/Int64).
    if (class_exists('MongoDB\\BSON\\Int32') && $value instanceof MongoDB\BSON\Int32) {
        // MongoDB\BSON\Int32 -> int
        return $value->getValue();
    }
    if (class_exists('MongoDB\\BSON\\Int64') && $value instanceof MongoDB\BSON\Int64) {
        return $value->getValue();
    }

    // Preserve ObjectId if already provided by the Mongo driver.
    if ($value instanceof MongoDB\BSON\ObjectId) {
        return $value;
    }

    // Preserve ints as-is (common for your seed data).
    if (is_int($value)) {
        return $value;
    }

    // Convert numeric strings (and numbers) into int.
    if (is_numeric($value) && !is_string($value)) {
        return (int)$value;
    }

    $normalized = is_string($value) ? trim($value) : (is_null($value) ? '' : (string)$value);

    // Some inputs may contain commas/spaces like "3 ,", normalize them.
    $normalized = str_replace(',', '', $normalized);
    $normalized = preg_replace('/\s+/', '', $normalized);

    if ($normalized === '') {
        return null;
    }

    // Numbers in seed data: "1", "-2", etc.
    if (preg_match('/^-?\d+$/', $normalized)) {
        return (int)$normalized;
    }

    // ObjectId: 24 hex chars.
    if (preg_match('/^[a-fA-F0-9]{24}$/', $normalized)) {
        return new MongoDB\BSON\ObjectId($normalized);
    }

    // Fallback: keep the token as string so queries can still match if needed.
    return $normalized;
}

