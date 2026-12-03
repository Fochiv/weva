<?php
declare(strict_types=1);

$testDriver = getenv('WEVA_TEST_DB_DRIVER') ?: 'sqlite';
$testDatabase = null;
if ($testDriver === 'sqlite') {
    $testDatabase = sys_get_temp_dir() . '/weva-admin-' . bin2hex(random_bytes(6)) . '.sqlite';
    putenv('WEVA_DB_DRIVER=sqlite');
    putenv('WEVA_SQLITE_PATH=' . $testDatabase);
} elseif ($testDriver === 'mysql') {
    if (getenv('WEVA_DB_NAME') !== 'weva_billing_test') {
        throw new RuntimeException('MySQL admin tests only run against the disposable weva_billing_test database.');
    }
    putenv('WEVA_DB_DRIVER=mysql');
} else {
    throw new RuntimeException('WEVA_TEST_DB_DRIVER must be sqlite or mysql.');
}

require_once __DIR__ . '/../database/migrate.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/listings.php';
require_once __DIR__ . '/../includes/listing-media.php';

function admin_test_expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('Admin test failed: ' . $message);
    }
}

function admin_test_user(PDO $pdo, string $role, string $suffix, string $name): int
{
    $roleQuery = $pdo->prepare('SELECT id FROM roles WHERE code = ?');
    $roleQuery->execute([$role]);
    $insert = $pdo->prepare(
        'INSERT INTO users (role_id, email, password_hash) VALUES (?, ?, ?)'
    );
    $insert->execute([
        (int) $roleQuery->fetchColumn(),
        'admin-test-' . $suffix . '@example.test',
        password_hash('test-password', PASSWORD_DEFAULT),
    ]);
    $userId = (int) $pdo->lastInsertId();
    $pdo->prepare(
        "INSERT INTO user_profiles (user_id, first_name, last_name, display_name, biography, preferred_language)
         VALUES (?, ?, 'Test', ?, '', 'fr')"
    )->execute([$userId, $name, $name . ' Test']);
    return $userId;
}

function admin_test_listing(PDO $pdo, int $ownerId, int $categoryId, string $title): int
{
    $insert = $pdo->prepare(
        "INSERT INTO listings
            (owner_user_id, category_id, title, description, status, availability_status, verification_status)
         VALUES (?, ?, ?, '', 'published', 'available', 'pending')"
    );
    $insert->execute([$ownerId, $categoryId, $title]);
    return (int) $pdo->lastInsertId();
}

try {
    $pdo = weva_db();
    $suffix = bin2hex(random_bytes(5));
    $adminId = admin_test_user($pdo, 'admin', $suffix . '-admin', 'Audit Admin');
    $ownerId = admin_test_user($pdo, 'owner', $suffix . '-owner', 'Property Owner');
    $userId = admin_test_user($pdo, 'user', $suffix . '-user', 'Public Member');
    $agentId = admin_test_user($pdo, 'agent', $suffix . '-agent', 'Property Agent');
    admin_test_expect(weva_admin_actor_is_active($adminId), 'an active administrator is authorized.');
    admin_test_expect(!weva_admin_actor_is_active($ownerId), 'an owner cannot use administrator operations.');

    $filteredUsers = weva_admin_user_list('admin-test-' . $suffix . '-user@example.test', 'user', 'active');
    admin_test_expect(count($filteredUsers) === 1 && (int) $filteredUsers[0]['id'] === $userId, 'user search and role/status filters return the matching database account.');
    $listingsBefore = listing_admin_counts()['total'];

    weva_admin_set_user_status($adminId, $userId, 'suspended', 'Test suspension');
    $userState = $pdo->prepare('SELECT status, auth_version FROM users WHERE id = ?');
    $userState->execute([$userId]);
    $suspendedUser = $userState->fetch();
    admin_test_expect($suspendedUser['status'] === 'suspended' && (int) $suspendedUser['auth_version'] === 2, 'suspension increments auth_version to revoke existing sessions.');
    weva_admin_set_user_status($adminId, $userId, 'active', 'Test reactivation');
    $userState->execute([$userId]);
    $reactivatedUser = $userState->fetch();
    admin_test_expect($reactivatedUser['status'] === 'active' && (int) $reactivatedUser['auth_version'] === 3, 'reactivation restores the account and invalidates old sessions.');

    foreach ([
        [$ownerId, $userId, 'suspended', 'non-admin actor must be rejected'],
        [$adminId, $adminId, 'suspended', 'an administrator cannot suspend their own account'],
    ] as [$actorId, $targetId, $status, $message]) {
        $blocked = false;
        try {
            weva_admin_set_user_status($actorId, $targetId, $status);
        } catch (InvalidArgumentException|RuntimeException $error) {
            $blocked = true;
        }
        admin_test_expect($blocked, $message);
    }
    $invalidStatusBlocked = false;
    try {
        weva_admin_set_user_status($adminId, $ownerId, 'deleted');
    } catch (InvalidArgumentException) {
        $invalidStatusBlocked = true;
    }
    admin_test_expect($invalidStatusBlocked, 'unsupported account statuses are rejected.');
    $adminTargetBlocked = false;
    try {
        weva_admin_set_user_status($adminId, $adminId + 999999, 'suspended');
    } catch (InvalidArgumentException) {
        $adminTargetBlocked = true;
    }
    admin_test_expect($adminTargetBlocked, 'administrator role accounts cannot be managed through public-user suspension.');

    $category = $pdo->query('SELECT id, is_active FROM listing_categories ORDER BY id LIMIT 1')->fetch();
    admin_test_expect(is_array($category), 'seed categories are available to administration.');
    admin_test_expect(weva_admin_listing_type_list() !== [], 'property types and their categories are available to the settings page.');
    $initialCategoryActive = (bool) $category['is_active'];
    weva_admin_update_category($adminId, (int) $category['id'], !$initialCategoryActive);
    $categoryState = $pdo->prepare('SELECT is_active FROM listing_categories WHERE id = ?');
    $categoryState->execute([(int) $category['id']]);
    admin_test_expect((bool) $categoryState->fetchColumn() !== $initialCategoryActive, 'category visibility is persisted.');
    weva_admin_update_category($adminId, (int) $category['id'], $initialCategoryActive);
    $nonAdminCategoryBlocked = false;
    try {
        weva_admin_update_category($ownerId, (int) $category['id'], !$initialCategoryActive);
    } catch (RuntimeException) {
        $nonAdminCategoryBlocked = true;
    }
    admin_test_expect($nonAdminCategoryBlocked, 'non-admin category changes are rejected.');

    $categoryId = (int) $category['id'];
    $approvedListing = admin_test_listing($pdo, $ownerId, $categoryId, 'Admin test approved ' . $suffix);
    $documentInsert = $pdo->prepare(
        "INSERT INTO listing_documents
            (listing_id, document_type, file_path, original_name, mime_type, file_size_bytes, status)
         VALUES (?, 'ownership', ?, 'owner-proof.pdf', 'application/pdf', 123, 'pending')"
    );
    $documentInsert->execute([$approvedListing, 'storage/uploads/listings/test-owner-proof.pdf']);
    $documentId = (int) $pdo->lastInsertId();
    $pdo->prepare(
        "INSERT INTO verification_records (listing_id, verification_type, status)
         VALUES (?, 'listing_documents', 'pending')"
    )->execute([$approvedListing]);

    listing_admin_review($approvedListing, $adminId, 'approved', 'Ownership document checked.');
    $approvalState = $pdo->prepare(
        'SELECT l.verification_status, d.status, v.status AS record_status, v.reviewed_by_user_id, v.review_note
         FROM listings l
         INNER JOIN listing_documents d ON d.listing_id = l.id
         INNER JOIN verification_records v ON v.listing_id = l.id
         WHERE l.id = ? AND d.id = ?'
    );
    $approvalState->execute([$approvedListing, $documentId]);
    $approved = $approvalState->fetch();
    admin_test_expect($approved['verification_status'] === 'verified', 'approval enables the verified badge.');
    admin_test_expect($approved['status'] === 'approved' && $approved['record_status'] === 'approved', 'approval updates the document and verification history.');
    admin_test_expect((int) $approved['reviewed_by_user_id'] === $adminId && $approved['review_note'] === 'Ownership document checked.', 'the reviewer and note are recorded.');

    $rejectedListing = admin_test_listing($pdo, $ownerId, $categoryId, 'Admin test rejected ' . $suffix);
    $documentInsert->execute([$rejectedListing, 'storage/uploads/listings/test-rejected-proof.pdf']);
    listing_admin_review($rejectedListing, $adminId, 'rejected', 'Document needs replacement.');
    $rejectedState = $pdo->prepare(
        'SELECT l.verification_status, d.status FROM listings l
         INNER JOIN listing_documents d ON d.listing_id = l.id WHERE l.id = ?'
    );
    $rejectedState->execute([$rejectedListing]);
    $rejected = $rejectedState->fetch();
    admin_test_expect($rejected['verification_status'] === 'rejected' && $rejected['status'] === 'rejected', 'rejection leaves the badge disabled and records the document outcome.');

    $noDocumentListing = admin_test_listing($pdo, $ownerId, $categoryId, 'Admin test no documents ' . $suffix);
    $missingDocumentsBlocked = false;
    try {
        listing_admin_review($noDocumentListing, $adminId, 'approved');
    } catch (InvalidArgumentException) {
        $missingDocumentsBlocked = true;
    }
    admin_test_expect($missingDocumentsBlocked, 'a listing without pending documents cannot be approved.');
    $nonAdminReviewBlocked = false;
    try {
        listing_admin_review($rejectedListing, $ownerId, 'approved');
    } catch (RuntimeException) {
        $nonAdminReviewBlocked = true;
    }
    admin_test_expect($nonAdminReviewBlocked, 'a non-admin cannot approve property documents.');

    $adminListings = listing_admin_all('Admin test approved ' . $suffix);
    admin_test_expect(count($adminListings) === 1 && (int) $adminListings[0]['id'] === $approvedListing, 'admin listing search returns the real matching listing.');
    admin_test_expect(listing_admin_counts()['total'] >= $listingsBefore + 3, 'listing dashboard counts include the new records.');
    admin_test_expect(listing_document_access_allowed($approvedListing, ['id' => $adminId, 'role_code' => 'admin', 'status' => 'active']), 'administrators can access private review documents.');
    admin_test_expect(listing_document_access_allowed($approvedListing, ['id' => $ownerId, 'role_code' => 'owner', 'status' => 'active']), 'the listing owner can access their own private documents.');
    admin_test_expect(!listing_document_access_allowed($approvedListing, ['id' => $agentId, 'role_code' => 'agent', 'status' => 'active']), 'unassigned agents cannot access private documents.');
    admin_test_expect(!listing_document_access_allowed($approvedListing, ['id' => $userId, 'role_code' => 'user', 'status' => 'active']), 'regular users cannot access private documents.');
    admin_test_expect(!listing_document_access_allowed($approvedListing, ['id' => $adminId, 'role_code' => 'admin', 'status' => 'suspended']), 'suspended administrators cannot access private documents.');

    $actionCodes = $pdo->prepare('SELECT action_code FROM admin_logs WHERE admin_user_id = ?');
    $actionCodes->execute([$adminId]);
    $loggedActions = $actionCodes->fetchAll(PDO::FETCH_COLUMN);
    foreach (['user_suspended', 'user_reactivated', 'listing_category_updated', 'listing_verification_approved', 'listing_verification_rejected'] as $expectedAction) {
        admin_test_expect(in_array($expectedAction, $loggedActions, true), 'audit log contains ' . $expectedAction . '.');
    }
    $auditRows = weva_admin_audit_list(100);
    admin_test_expect(count($auditRows) >= 6, 'the audit history is available to the admin UI.');

    echo "WEVA administrator tests passed.\n";
} finally {
    if (is_string($testDatabase) && is_file($testDatabase)) {
        unlink($testDatabase);
    }
}
