<?php
require_once "../includes/auth_check.php";
require_once "../includes/csrf.php";
require_once "../config/db_connect.php";
require_once "../includes/flash_messages.php";

if (!in_array($_SESSION["role_name"], ["Admin", "Staff"], true)) {
    set_flash_message(
        'supplier',
        'You do not have permission to perform this action.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}

$supplier_id = filter_var(
    $_GET["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);
$supplier_name = $contact_name = $email = $phone = $address = "";
$supplier_name_err = $contact_name_err = $email_err = $phone_err = $address_err = $supplier_err = "";
$supplier_info = "";

if ($supplier_id === false) {
    set_flash_message(
        'supplier',
        'Invalid supplier ID.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}
$sql = "SELECT * FROM suppliers WHERE supplier_id = :supplier_id";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':supplier_id' => $supplier_id]);
    $supplier = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$supplier) {
        set_flash_message(
            'supplier',
            'Supplier not found.',
            FLASH_ERROR
        );
        header("Location: index.php");
        exit;
    } else {
        $supplier_name = $supplier["supplier_name"];
        $contact_name = $supplier["contact_name"];
        $email = $supplier["email"];
        $phone = $supplier["phone"];
        $address = $supplier["address"];
    }
    
} catch (PDOException $e){
    error_log("Supplier database error: " . $e->getMessage());
    set_flash_message(
        'supplier',
        'supplier database error.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!validateCSRF()) {
        set_flash_message(
        'supplier',
        'Your session may have expired or the form submission was invalid. Please try again.',
        FLASH_ERROR
        );
        header("Location: index.php");
        exit;
    }

    $supplier_name = trim($_POST["supplier_name"] ?? "");
    $contact_name = trim($_POST["contact_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if ($supplier_name === "") {
        $supplier_name_err = "Please enter a Supplier name.";
    } elseif (!preg_match("/^[\p{L}\p{N}\s&'-]+$/u", $supplier_name)) {
        $supplier_name_err = "Supplier name contains invalid characters.";
    } elseif (mb_strlen($supplier_name) > 100) {
        $supplier_name_err = "Supplier name cannot exceed 100 characters.";
    } 
    if (empty($supplier_name_err)) {
        $sql = "SELECT supplier_id
        FROM suppliers
        WHERE supplier_name = :supplier_name
        AND supplier_id != :supplier_id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':supplier_name' => $supplier_name,
            ':supplier_id' => $supplier_id]);
            if ($stmt->fetchColumn()) {
                $supplier_name_err = "This supplier name already exists.";
            }
        } catch (PDOException $e) {
            error_log("Supplier database error: " . $e->getMessage());
            $supplier_err = "Something went wrong. Please try again later.";
        }
    }
    if (mb_strlen($contact_name) > 100) {
            $contact_name_err = "Contact name cannot exceed 100 characters.";
    } elseif ($contact_name !== "" && !preg_match("/^[\p{L}\p{N}\s&'-]+$/u", $contact_name)) {
            $contact_name_err = "Contact name contains invalid characters.";
    }
    if (mb_strlen($email) > 255) {
            $email_err = "Email cannot exceed 255 characters.";
    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email_err = "Please enter a valid email address.";
    }
    if (mb_strlen($phone) > 30) {
            $phone_err = "Phone number cannot exceed 30 characters.";
    }
    if (mb_strlen($address) > 255) {
        $address_err = "Address cannot exceed 255 characters.";
    }
    
    if (empty($supplier_name_err) && empty($contact_name_err) && empty($email_err) && empty($phone_err) && empty($address_err) && empty($supplier_err)) {
        $sql = "UPDATE suppliers
        SET supplier_name = :supplier_name,
        contact_name = :contact_name,
        email = :email,
        phone = :phone,
        address = :address
        WHERE supplier_id = :supplier_id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':supplier_id' => $supplier_id,
                ':supplier_name' => $supplier_name,
                ':contact_name' => $contact_name,
                ':email' => $email,
                ':phone' => $phone,
                ':address' => $address
            ]);
            if ($stmt->rowCount() > 0) {
                set_flash_message(
                'supplier',
                'Supplier successfully edited',
                FLASH_SUCCESS
                );
                header("Location: index.php");
                exit;
            } else {
                $supplier_info = "No changes were made.";
            }
        } catch (PDOException $e) {
            error_log("Supplier database error: " . $e->getMessage());
            $supplier_err = "Something went wrong. Please try again later.";
        }
    }
}
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Edit Supplier</h1>
    </div>

    <?php if (!empty($supplier_err)): ?>
    <div class="alert alert-danger" id="supplier_err">
        <?= htmlspecialchars($supplier_err, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($supplier_info)): ?>
    <div class="alert alert-info" id="supplier_info">
        <?= htmlspecialchars($supplier_info, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <form action="edit.php?id=<?= (int)$supplier_id ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
            <label for="supplier_name">Supplier Name</label>
            <input type="text" name="supplier_name" id="supplier_name" maxlength="100" required class="form-control <?php echo (!empty($supplier_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($supplier_name, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="invalid-feedback" id="supplier_name_err">
                <?= htmlspecialchars($supplier_name_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="form-group">
            <label for="contact_name">Contact Name</label>
            <input type="text" name="contact_name" id="contact_name" maxlength="100" class="form-control <?php echo (!empty($contact_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($contact_name, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="invalid-feedback" id="contact_name_err">
                <?= htmlspecialchars($contact_name_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" maxlength="255" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="invalid-feedback" id="email_err">
                <?= htmlspecialchars($email_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="tel" name="phone" id="phone" maxlength="30" class="form-control <?php echo (!empty($phone_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="invalid-feedback" id="phone_err">
                <?= htmlspecialchars($phone_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="form-group">
            <label for="address">Address</label>
            <textarea name="address" id="address" maxlength="255" class="form-control <?php echo (!empty($address_err)) ? 'is-invalid' : ''; ?>"><?php echo htmlspecialchars($address, ENT_QUOTES, 'UTF-8'); ?></textarea>
            <span class="invalid-feedback" id="address_err">
                <?= htmlspecialchars($address_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="d-flex justify-content-between">
            <a href="index.php" class="btn btn-secondary">Cancel</a>
            <input type="submit" class="btn btn-primary" value="Save Changes">
        </div>
    </form>
</main>
<?php require_once "../includes/footer.php"; ?>