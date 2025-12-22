<?php
ob_start();
// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request. Please try again.";
    } elseif (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $email = sanitizeInput($_POST['email']);
                $password = password_hash($_POST['password'] ?: 'admin123', PASSWORD_DEFAULT);
                $role = sanitizeInput($_POST['role']);
                $first_name = sanitizeInput($_POST['first_name']);
                $last_name = sanitizeInput($_POST['last_name']);

                $stmt = $db->prepare("INSERT INTO users (email, password, role, first_name, last_name) VALUES (?, ?, ?, ?, ?)");
                if ($stmt->execute([$email, $password, $role, $first_name, $last_name])) {
                    $new_user_id = $db->lastInsertId();
                    logAuditAction('USER_CREATED', $new_user_id, "Created user: $email with role: $role");
                    $success = "User created successfully!";
                } else {
                    $error = "Failed to create user.";
                }
                break;

            case 'update':
                $id = sanitizeInput($_POST['user_id']);
                $email = sanitizeInput($_POST['email']);
                $first_name = sanitizeInput($_POST['first_name']);
                $last_name = sanitizeInput($_POST['last_name']);
                $role = sanitizeInput($_POST['role']);

                if (($_POST['confirm_text'] ?? '') !== 'CHANGE') {
                    $error = 'Confirmation text incorrect. Type CHANGE to proceed.';
                    break;
                }
                $stmt = $db->prepare("UPDATE users SET email = ?, first_name = ?, last_name = ?, role = ? WHERE id = ?");
                if ($stmt->execute([$email, $first_name, $last_name, $role, $id])) {
                    logAuditAction('USER_UPDATED', $id, "Updated user: $email, role changed to: $role");
                    $success = "User updated successfully!";
                } else {
                    $error = "Failed to update user.";
                }
                break;

            case 'delete':
                $id = sanitizeInput($_POST['user_id']);
                // Get user info before deletion for audit
                $stmt = $db->prepare("SELECT email, role FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $user_info = $stmt->fetch();

                if (($_POST['confirm_text'] ?? '') !== 'DELETE') {
                    $error = 'Confirmation text incorrect. Type DELETE to proceed.';
                    break;
                }
                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                if ($stmt->execute([$id])) {
                    logAuditAction('USER_DELETED', $id, "Deleted user: {$user_info['email']} with role: {$user_info['role']}");
                    $success = "User deleted successfully!";
                }
                else {
                    $error = "Failed to delete user.";
                }
                break;

            case 'reset_password':
                requireHTTPS(); // Require HTTPS for password operations
                $id = sanitizeInput($_POST['user_id']);
                $new_password = $_POST['new_password']; // Don't sanitize password (may contain special chars)

                if (($_POST['confirm_text'] ?? '') !== 'CHANGE') {
                    $error = 'Confirmation text incorrect. Type CHANGE to reset password.';
                    break;
                }
                // Validation
                if (empty($new_password)) {
                    $error = "Password cannot be empty.";
                } elseif (strlen($new_password) < 8) {
                    $error = "Password must be at least 8 characters long.";
                } elseif (!preg_match('/[A-Z]/', $new_password)) {
                    $error = "Password must contain at least one uppercase letter.";
                } elseif (!preg_match('/[a-z]/', $new_password)) {
                    $error = "Password must contain at least one lowercase letter.";
                } elseif (!preg_match('/[0-9]/', $new_password)) {
                    $error = "Password must contain at least one number.";
                } else {
                    // Get user info for audit
                    $stmt = $db->prepare("SELECT email FROM users WHERE id = ?");
                    $stmt->execute([$id]);
                    $user_info = $stmt->fetch();

                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                    if ($stmt->execute([$hashed_password, $id])) {
                        // Clear the password from memory
                        $new_password = null;
                        unset($new_password);

                        logAuditAction('PASSWORD_RESET', $id, "Password reset for user: {$user_info['email']}");
                        $success = "Password has been reset successfully.";
                    } else {
                        $error = "Unable to reset password. Try again.";
                    }
                }
                break;
        }
    }
}

// Get users with pagination
$page = (int)($_GET['p'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';

$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($role_filter) {
    $where_conditions[] = "role = ?";
    $params[] = $role_filter;
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$stmt = $db->prepare("SELECT COUNT(*) as total FROM users $where_clause");
$stmt->execute($params);
$total_users = $stmt->fetch()['total'];
$total_pages = ceil($total_users / $limit);

$stmt = $db->prepare("SELECT * FROM users $where_clause ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<div class="bg-white rounded-lg shadow-sm">
    <!-- Header -->
    <div class="px-6 py-4 border-b border-gray-200">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-900">Manage Users</h2>
            <button onclick="openCreateModal()" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition">
                <i class="fas fa-plus mr-2"></i>Add User
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="px-6 py-4 bg-gray-50 border-b">
        <form method="GET" class="flex gap-4">
            <input type="hidden" name="page" value="manage-users-reusable">
            <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>" class="px-3 py-2 border border-gray-300 rounded-md">
            <select name="role" class="px-3 py-2 border border-gray-300 rounded-md">
                <option value="">All Roles</option>
                <option value="ADMIN" <?php echo $role_filter === 'ADMIN' ? 'selected' : ''; ?>>Admin</option>
                <option value="TEACHER" <?php echo $role_filter === 'TEACHER' ? 'selected' : ''; ?>>Teacher</option>
                <option value="STUDENT" <?php echo $role_filter === 'STUDENT' ? 'selected' : ''; ?>>Student</option>
            </select>
            <button type="submit" class="bg-gray-600 text-white px-4 py-2 rounded-md hover:bg-gray-700">Filter</button>
        </form>
    </div>

    <!-- Messages -->
    <?php if (isset($success)): ?>
        <div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">
            <?php echo htmlspecialchars($success); ?>
        </div>
        <script>setTimeout(function() { const toast = document.getElementById('toast'); if(toast) toast.remove(); }, 3000);</script>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">
            <?php echo htmlspecialchars($error); ?>
        </div>
        <script>setTimeout(function() { const toast = document.getElementById('toast'); if(toast) toast.remove(); }, 3000);</script>
    <?php endif; ?>

    <!-- Users Table -->
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($users as $user): ?>
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-gray-300 rounded-full flex items-center justify-center">
                                <i class="fas fa-user text-gray-600"></i>
                            </div>
                            <div class="ml-4">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                <div class="text-sm text-gray-500">ID: <?php echo substr($user['id'], 0, 8); ?>...</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($user['email']); ?></td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                            <?php echo $user['role'] === 'ADMIN' ? 'bg-red-100 text-red-800' :
                                     ($user['role'] === 'TEACHER' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'); ?>">
                            <?php echo $user['role']; ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                            <?php echo $user['status'] ?? 'ACTIVE'; ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        <div class="flex flex-col md:flex-row md:space-x-2 space-y-1 md:space-y-0">
                            <button onclick="editUser('<?php echo $user['id']; ?>', '<?php echo htmlspecialchars($user['email']); ?>', '<?php echo htmlspecialchars($user['first_name']); ?>', '<?php echo htmlspecialchars($user['last_name']); ?>', '<?php echo $user['role']; ?>')"
                                    class="text-indigo-600 hover:text-indigo-900 text-xs md:text-sm">Edit</button>
                            <button onclick="resetPassword('<?php echo $user['id']; ?>', '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')"
                                    class="text-orange-600 hover:text-orange-900 text-xs md:text-sm">Reset Password</button>
                            <button onclick="deleteUser('<?php echo $user['id']; ?>', '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')"
                                    class="text-red-600 hover:text-red-900 text-xs md:text-sm">Delete</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="px-6 py-4 border-t border-gray-200">
        <div class="flex items-center justify-between">
            <div class="text-sm text-gray-700">
                Showing <?php echo ($offset + 1); ?> to <?php echo min($offset + $limit, $total_users); ?> of <?php echo $total_users; ?> users
            </div>
            <div class="flex space-x-2">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=manage-users-reusable&p=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>"
                       class="px-3 py-2 text-sm <?php echo $i == $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> rounded">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Create/Edit User Modal -->
<div id="userModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4" id="modalTitle">Add New User</h3>
            <form id="userForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="user_id" id="userId">

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                    <input type="email" name="email" id="userEmail" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>

                <div class="mb-4" id="passwordField">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                    <input type="password" name="password" id="userPassword" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <p class="text-xs text-gray-500 mt-1">Leave blank for default password (admin123)</p>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">First Name</label>
                    <input type="text" name="first_name" id="userFirstName" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Last Name</label>
                    <input type="text" name="last_name" id="userLastName" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                    <select name="role" id="userRole" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="STUDENT">Student</option>
                        <option value="TEACHER">Teacher</option>
                        <option value="ADMIN">Admin</option>
                    </select>
                </div>
                <div class="mb-4 hidden" id="editConfirmBlock">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Type <span class="font-bold text-red-600">CHANGE</span> to confirm
                    </label>
                    <input type="text" name="confirm_text" id="editConfirmInput"
                          data-confirm-keyword="CHANGE"
                          class="w-full px-3 py-2 border border-red-300 rounded-md"
                          placeholder="CHANGE">
                </div>

                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div id="resetPasswordModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Reset Password</h3>
            <p class="text-sm text-gray-600 mb-4">Reset password for <span id="resetUserName" class="font-medium"></span></p>
            <form id="resetPasswordForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="resetUserId">

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                    <input type="password" name="new_password" id="newPassword" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md"
                           minlength="8" placeholder="Enter new password">
                    <p class="text-xs text-gray-500 mt-1">Must be 8+ characters with uppercase, lowercase, and number</p>
                    <div id="passwordError" class="text-xs text-red-500 mt-1 hidden">Password does not meet requirements.</div>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Type <span class="font-bold text-orange-600">CHANGE</span> to confirm
                    </label>
                    <input type="text" name="confirm_text" id="resetConfirmInput"
                          data-confirm-keyword="CHANGE"
                          class="w-full px-3 py-2 border border-orange-300 rounded-md"
                          placeholder="CHANGE">
                </div>

                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeResetPasswordModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">Cancel</button>
                    <button type="submit" id="resetPasswordBtn" class="px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-700 disabled:opacity-50 disabled:cursor-not-allowed">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Confirm Delete</h3>
            <p class="text-sm text-gray-500 mb-4">Are you sure you want to delete <span id="deleteUserName" class="font-medium"></span>?</p>
            <form id="deleteForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="user_id" id="deleteUserId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Type <span class="font-bold text-red-600">DELETE</span> to confirm
                    </label>
                    <input type="text" name="confirm_text" id="deleteConfirmInput"
                          data-confirm-keyword="DELETE"
                          class="w-full px-3 py-2 border border-red-300 rounded-md"
                          placeholder="DELETE">
                </div>
                <div class="flex justify-center space-x-3">
                    <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="../../../assets/js/mobile-responsive-all.js"></script>
<script>
function openCreateModal() {
    document.getElementById('modalTitle').textContent = 'Add New User';
    document.getElementById('formAction').value = 'create';
    document.getElementById('userForm').reset();
    document.getElementById('passwordField').style.display = 'block';
    document.getElementById('userModal').classList.remove('hidden');
    document.getElementById('editConfirmBlock').classList.add('hidden');
}

function editUser(id, email, firstName, lastName, role) {
    document.getElementById('modalTitle').textContent = 'Edit User';
    document.getElementById('formAction').value = 'update';
    document.getElementById('userId').value = id;
    document.getElementById('userEmail').value = email;
    document.getElementById('userFirstName').value = firstName;
    document.getElementById('userLastName').value = lastName;
    document.getElementById('userRole').value = role;
    document.getElementById('passwordField').style.display = 'none';
    document.getElementById('userModal').classList.remove('hidden');
    document.getElementById('editConfirmBlock').classList.remove('hidden');

}

function deleteUser(id, name) {
    document.getElementById('deleteUserId').value = id;
    document.getElementById('deleteUserName').textContent = name;
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('userModal').classList.add('hidden');
}

function resetPassword(id, name) {
    document.getElementById('resetUserId').value = id;
    document.getElementById('resetUserName').textContent = name;
    document.getElementById('resetPasswordForm').reset();
    document.getElementById('passwordError').classList.add('hidden');
    document.getElementById('resetPasswordBtn').disabled = false;
    document.getElementById('resetPasswordModal').classList.remove('hidden');
}

function closeResetPasswordModal() {
    document.getElementById('resetPasswordModal').classList.add('hidden');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
}

// Password validation
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('newPassword');
    const passwordError = document.getElementById('passwordError');
    const resetBtn = document.getElementById('resetPasswordBtn');
    const resetForm = document.getElementById('resetPasswordForm');

    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            if (password.length > 0 && password.length < 8) {
                passwordError.textContent = 'Password must be at least 8 characters long.';
                passwordError.classList.remove('hidden');
                resetBtn.disabled = true;
            } else {
                passwordError.classList.add('hidden');
                resetBtn.disabled = false;
            }
        });
    }

    if (resetForm) {
        resetForm.addEventListener('submit', function() {
            resetBtn.disabled = true;
            resetBtn.textContent = 'Resetting...';
        });
    }
});
</script>