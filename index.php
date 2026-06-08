<?php
// Start session to store system data temporary without a database
session_start();

// Initialize clean empty data structures by default
if (!isset($_SESSION['lecturers'])) { $_SESSION['lecturers'] = []; }
if (!isset($_SESSION['crs'])) { $_SESSION['crs'] = []; }
if (!isset($_SESSION['messages'])) { $_SESSION['messages'] = []; }

// Admin Credentials for registering Class Representatives (CRs)
$admin_email = "ishiamichael456@gmail.com";
$admin_pass = "admin12";

$message = "";

// Helper function to get the current English day, date, and time automatically
function get_current_datetime() {
    return date('l, d-m-Y H:i');
}

// 1. POST FORM HANDLING
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Lecturer Registration
    if (isset($_POST['register_lecturer'])) {
        $email = $_POST['email'];
        $exists = false;
        foreach ($_SESSION['lecturers'] as $lec) {
            if ($lec['email'] == $email) { $exists = true; break; }
        }
        
        if ($exists) {
            $message = "<div class='alert danger'>This email address is already registered by another lecturer!</div>";
        } else {
            $_SESSION['lecturers'][] = [
                'id' => count($_SESSION['lecturers']) + 1,
                'name' => $_POST['name'],
                'email' => $email,
                'password' => $_POST['password'],
                'department' => $_POST['department']
            ];
            $message = "<div class='alert success'>Registration successful! You can now log in.</div>";
        }
    }
    
    // Admin Registering a CR
    if (isset($_POST['register_cr'])) {
        $_SESSION['crs'][] = [
            'id' => count($_SESSION['crs']) + 1,
            'name' => $_POST['name'],
            'email' => $_POST['email'],
            'password' => $_POST['password'],
            'course' => $_POST['course']
        ];
        $message = "<div class='alert success'>Class Representative (CR) successfully registered into the system!</div>";
    }
    
    // Login Routing (Admin, Lecturer, or CR)
    if (isset($_POST['login'])) {
        $email = $_POST['email'];
        $password = $_POST['password'];
        
        // Check Admin Credentials
        if ($email == $admin_email && $password == $admin_pass) {
            $_SESSION['role'] = 'admin';
            $_SESSION['user_id'] = 0;
            $_SESSION['user_name'] = 'University Administrator';
            header("Location: ?page=admin_dashboard"); exit;
        }
        
        // Check Lecturer Database
        foreach ($_SESSION['lecturers'] as $lec) {
            if ($lec['email'] == $email && $lec['password'] == $password) {
                $_SESSION['role'] = 'lecturer';
                $_SESSION['user_id'] = $lec['id'];
                $_SESSION['user_name'] = $lec['name'];
                header("Location: ?page=lecturer_dashboard"); exit;
            }
        }
        
        // Check CR Database
        foreach ($_SESSION['crs'] as $cr) {
            if ($cr['email'] == $email && $cr['password'] == $password) {
                $_SESSION['role'] = 'cr';
                $_SESSION['user_id'] = $cr['id'];
                $_SESSION['user_name'] = $cr['name'];
                header("Location: ?page=cr_dashboard"); exit;
            }
        }
        
        $message = "<div class='alert danger'>Invalid Email Address or Password!</div>";
    }
    
    // CR Sending message to a targeted Lecturer
    if (isset($_POST['send_to_lecturer'])) {
        $_SESSION['messages'][] = [
            'id' => count($_SESSION['messages']) + 1,
            'sender_role' => 'cr',
            'sender_id' => $_SESSION['user_id'],
            'sender_name' => $_SESSION['user_name'],
            'receiver_id' => $_POST['lecturer_id'],
            'message' => $_POST['message_text'],
            'datetime' => get_current_datetime(),
            'file_name' => null,
            'file_data' => null
        ];
        $message = "<div class='alert success'>Message successfully sent to the Lecturer!</div>";
    }
    
    // Lecturer Replying to a specific CR & Uploading Document
    if (isset($_POST['reply_to_cr'])) {
        $file_name = null;
        $file_data = null;
        
        // Handle file upload parameters safely
        if (isset($_FILES['document']) && $_FILES['document']['error'] == 0) {
            $file_name = $_FILES['document']['name'];
            // Convert to base64 string layout to bypass external directory dependency
            $file_data = base64_encode(file_get_contents($_FILES['document']['tmp_name']));
        }
        
        $_SESSION['messages'][] = [
            'id' => count($_SESSION['messages']) + 1,
            'sender_role' => 'lecturer',
            'sender_id' => $_SESSION['user_id'],
            'sender_name' => $_SESSION['user_name'],
            'receiver_id' => $_POST['cr_id'], 
            'message' => $_POST['message_text'],
            'datetime' => get_current_datetime(),
            'file_name' => $file_name,
            'file_data' => $file_data
        ];
        $message = "<div class='alert success'>Reply and document successfully dispatched to the CR!</div>";
    }
}

// 2. GET REQUEST ACTIONS
// Delete Conversation Thread (Exclusive feature for Lecturer privacy control)
if (isset($_GET['action']) && $_GET['action'] == 'delete_msg' && $_SESSION['role'] == 'lecturer') {
    $msg_id = $_GET['id'];
    foreach ($_SESSION['messages'] as $key => $msg) {
        if ($msg['id'] == $msg_id) {
            unset($_SESSION['messages'][$key]);
            break;
        }
    }
    $message = "<div class='alert success'>Communication log deleted permanently!</div>";
}

// Download Attachment Stream Logic
if (isset($_GET['action']) && $_GET['action'] == 'download' && isset($_GET['id'])) {
    $msg_id = $_GET['id'];
    foreach ($_SESSION['messages'] as $msg) {
        if ($msg['id'] == $msg_id && $msg['file_data'] != null) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $msg['file_name'] . '"');
            echo base64_decode($msg['file_data']);
            exit;
        }
    }
}

// Global System Logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    unset($_SESSION['role']); unset($_SESSION['user_id']); unset($_SESSION['user_name']);
    header("Location: ?page=login"); exit;
}

$page = isset($_GET['page']) ? $_GET['page'] : 'login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Communication Portal - CRs & Lecturers</title>
    <style>
        :root { --primary: #0f172a; --accent: #2563eb; --bg: #f8fafc; --border: #e2e8f0; --danger: #dc2626; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, sans-serif; }
        body { background: var(--bg); color: #334155; padding-bottom: 50px; }
        nav { background: var(--primary); color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .container { max-width: 1000px; margin: 2rem auto; padding: 0 1rem; }
        .card { background: white; padding: 1.5rem; border-radius: 8px; border: 1px solid var(--border); margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        h2 { margin-bottom: 1rem; color: var(--primary); }
        .form-group { margin-bottom: 1rem; }
        label { display: block; margin-bottom: 0.3rem; font-weight: 600; font-size: 0.9rem; }
        .form-control { width: 100%; padding: 0.6rem; border: 1px solid var(--border); border-radius: 6px; outline: none; }
        .btn { padding: 0.6rem 1.2rem; background: var(--accent); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .btn-danger { background: var(--danger); }
        .alert { padding: 0.8rem; border-radius: 6px; margin-bottom: 1rem; font-weight: bold; text-align: center; }
        .success { background: #dcfce7; color: #166534; }
        .danger { background: #fee2e2; color: #991b1b; }
        .msg-box { border-left: 4px solid var(--accent); background: #f1f5f9; padding: 1rem; margin-bottom: 1rem; border-radius: 0 8px 8px 0; position: relative; }
        .msg-meta { font-size: 0.8rem; color: #64748b; margin-top: 0.5rem; }
        .badge { padding: 0.2rem 0.5rem; font-size: 0.75rem; border-radius: 4px; color: white; font-weight: bold; }
        .badge-cr { background: #eab308; color: black; }
        .badge-lec { background: #10b981; }
        .flex-container { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        @media(max-width: 768px){ .flex-container { grid-template-columns: 1fr; } }
        .download-link { display: inline-block; background: #e2e8f0; padding: 0.3rem 0.6rem; border-radius: 4px; text-decoration: none; color: #1e293b; font-size: 0.85rem; font-weight: bold; margin-top: 5px; }
        .delete-link { color: var(--danger); text-decoration: none; font-size: 0.85rem; font-weight: bold; float: right; }
    </style>
</head>
<body>

<nav>
    <h2 style="color:white";>🎓Mzumbe-Communication Portal CRS AND LECTURERS</h2>
    <?php if(isset($_SESSION['role'])): ?>
        <div>
            <span>Welcome, <strong><?php echo $_SESSION['user_name']; ?></strong> (<?php echo strtoupper($_SESSION['role']); ?>)</span>
            <a href="?action=logout" style="color: #fda4af; margin-left: 15px; text-decoration: none; font-weight: bold;">Logout</a>
        </div>
    <?php endif; ?>
</nav>

<div class="container">
    <?php echo $message; ?>

    <!-- ================= 1. LOGIN PAGE ================= -->
    <?php if($page == 'login'): ?>
        <div class="card" style="max-width: 450px; margin: 4rem auto;">
            <h2>System Login</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required class="form-control" placeholder=" Email">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required class="form-control" placeholder="Enter your secret key">
                </div>
                <button type="submit" name="login" class="btn" style="width:100%;">Log In</button>
            </form>
            <p style="margin-top: 1rem; text-align: center; font-size: 0.9rem;">
                Are you a Lecturer? <a href="?page=register_lecturer" style="color: var(--accent); font-weight: bold;">Create an Account Here</a>
            </p>
        </div>

    <!-- ================= 2. LECTURER REGISTRATION ================= -->
    <?php elseif($page == 'register_lecturer'): ?>
        <div class="card" style="max-width: 500px; margin: 4rem auto;">
            <h2>Lecturer Self-Registration</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Full Names</label>
                    <input type="text" name="name" required class="form-control" placeholder="e.g., Dr. Jane Doe">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required class="form-control" placeholder="username@uoa.com">
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <input type="text" name="department" required class="form-control" placeholder="e.g., Computer Science & Engineering">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required class="form-control" placeholder="Create login security key">
                </div>
                <button type="submit" name="register_lecturer" class="btn" style="width: 100%;">Complete Account Registration</button>
            </form>
            <p style="margin-top: 1rem; text-align: center;"><a href="?page=login">← Back to Login Portal</a></p>
        </div>

    <!-- ================= 3. ADMIN DASHBOARD (REGISTERING CR) ================= -->
    <?php elseif($page == 'admin_dashboard' && $_SESSION['role'] == 'admin'): ?>
        <h2>Administrative Dashboard</h2>
        <div class="flex-container">
            <div class="card">
                <h3>Register New Class Representative (CR)</h3>
                <form method="POST" style="margin-top: 1rem;">
                    <div class="form-group">
                        <label>CR Full Name</label>
                        <input type="text" name="name" required class="form-control" placeholder="Student Representative Full Name">
                    </div>
                    <div class="form-group">
                        <label>Official CR Email Address</label>
                        <input type="email" name="email" required class="form-control" placeholder="student.cr@uoa.com">
                    </div>
                    <div class="form-group">
                        <label>Class / Assigned Degree Program</label>
                        <input type="text" name="course" required class="form-control" placeholder="e.g., BSc. in IT - Year 2">
                    </div>
                    <div class="form-group">
                        <label>Temporary Account Password</label>
                        <input type="password" name="password" required class="form-control" placeholder="Assign temporary access key">
                    </div>
                    <button type="submit" name="register_cr" class="btn">Register CR Profile</button>
                </form>
            </div>
            
            <div class="card">
                <h3>Registered CR Deployment Log (Total: <?php echo count($_SESSION['crs']); ?>)</h3>
                <div style="margin-top: 1rem;">
                    <?php if(empty($_SESSION['crs'])): ?>
                        <p style="font-style: italic; color: #64748b;">No Class Representatives registered into the system yet.</p>
                    <?php else: ?>
                        <ul style="list-style-type: none;">
                            <?php foreach($_SESSION['crs'] as $cr): ?>
                                <li style="padding: 8px 0; border-bottom: 1px solid var(--border)">
                                    💼 <strong><?php echo htmlspecialchars($cr['name']); ?></strong> - <?php echo htmlspecialchars($cr['course']); ?> <br>
                                    <small style="color: #64748b;">Email: <?php echo htmlspecialchars($cr['email']); ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    <!-- ================= 4. CR DASHBOARD (COMMUNICATION) ================= -->
    <?php elseif($page == 'cr_dashboard' && $_SESSION['role'] == 'cr'): ?>
        <h2>Class Representative (CR) Terminal</h2>
        <div class="flex-container">
            <!-- Send Message form -->
            <div class="card">
                <h3>Dispatch Notice to a Lecturer</h3>
                <form method="POST" style="margin-top: 1rem;">
                    <div class="form-group">
                        <label>Select Intended Lecturer Target</label>
                        <select name="lecturer_id" required class="form-control">
                            <option value="">-- Choose Target Lecturer --</option>
                            <?php foreach($_SESSION['lecturers'] as $lec): ?>
                                <option value="<?php echo $lec['id']; ?>"><?php echo htmlspecialchars($lec['name']); ?> (<?php echo htmlspecialchars($lec['department']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Message / Information Body</label>
                        <textarea name="message_text" rows="5" required class="form-control" placeholder="Type information notes or scheduling changes meant exclusively for this lecturer..."></textarea>
                    </div>
                    <button type="submit" name="send_to_lecturer" class="btn">Send Official Notice</button>
                </form>
            </div>
            
            <!-- CR Inbox container -->
            <div class="card">
                <h3>Communication History & Feedback Feed</h3>
                <div style="margin-top: 1rem; max-height: 500px; overflow-y: auto;">
                    <?php 
                    $my_id = $_SESSION['user_id'];
                    $has_messages = false;
                    
                    // Display communications in a clean chat feed architecture (Newest first)
                    foreach(array_reverse($_SESSION['messages']) as $msg) {
                        if (($msg['sender_role'] == 'cr' && $msg['sender_id'] == $my_id) || ($msg['sender_role'] == 'lecturer' && $msg['receiver_id'] == $my_id)) {
                            $has_messages = true;
                            ?>
                            <div class="msg-box">
                                <span class="badge <?php echo ($msg['sender_role'] == 'cr') ? 'badge-cr' : 'badge-lec'; ?>">
                                    <?php echo ($msg['sender_role'] == 'cr') ? 'You (CR)' : 'Lecturer: '.$msg['sender_name']; ?>
                                </span>
                                <p style="margin-top: 5px; font-size: 0.95rem;"><?php echo htmlspecialchars($msg['message']); ?></p>
                                
                                <?php if($msg['file_name'] != null): ?>
                                    <div>
                                        <a href="?action=download&id=<?php echo $msg['id']; ?>" class="download-link">📥 Download Document: <?php echo htmlspecialchars($msg['file_name']); ?></a>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="msg-meta">Timestamp: <?php echo $msg['datetime']; ?></div>
                            </div>
                            <?php
                        }
                    }
                    if(!$has_messages) {
                        echo '<p style="font-style: italic; color: #64748b;">No communication streams discovered for your account yet.</p>';
                    }
                    ?>
                </div>
            </div>
        </div>

    <!-- ================= 5. LECTURER DASHBOARD (INBOX, REPLY, DOCUMENT ARCHIVE & REMOVALS) ================= -->
    <?php elseif($page == 'lecturer_dashboard' && $_SESSION['role'] == 'lecturer'): ?>
        <h2>Lecturer Hub Dashboard</h2>
        <p style="margin-bottom: 1.5rem; color: #64748b;">You are securely viewing messages intended only for your eyes. You hold total access to reply, upload support paperwork, and terminate logs.</p>
        
        <div class="flex-container">
            <!-- Lecturer Dedicated Feed -->
            <div class="card">
                <h3>Your Correspondence Inbox</h3>
                <div style="margin-top: 1rem;">
                    <?php 
                    $lec_id = $_SESSION['user_id'];
                    $has_lec_messages = false;
                    
                    foreach(array_reverse($_SESSION['messages']) as $msg) {
                        if (($msg['sender_role'] == 'cr' && $msg['receiver_id'] == $lec_id) || ($msg['sender_role'] == 'lecturer' && $msg['sender_id'] == $lec_id)) {
                            $has_lec_messages = true;
                            ?>
                            <div class="msg-box" style="border-left-color: #10b981;">
                                <a href="?action=delete_msg&id=<?php echo $msg['id']; ?>" class="delete-link" onclick="return confirm('Are you sure you want to completely erase this communication record?')">🗑️ Delete</a>
                                
                                <span class="badge <?php echo ($msg['sender_role'] == 'cr') ? 'badge-cr' : 'badge-lec'; ?>">
                                    <?php echo ($msg['sender_role'] == 'cr') ? 'From CR: '.$msg['sender_name'] : 'You (Lecturer)'; ?>
                                </span>
                                
                                <p style="margin-top: 5px; font-size: 0.95rem;"><?php echo htmlspecialchars($msg['message']); ?></p>
                                
                                <?php if($msg['file_name'] != null): ?>
                                    <div><small style="color:#0284c7; font-weight: 600;">📎 Attachment Dispatched: <?php echo htmlspecialchars($msg['file_name']); ?></small></div>
                                <?php endif; ?>
                                
                                <div class="msg-meta">Recorded Time: <?php echo $msg['datetime']; ?></div>
                            </div>
                            <?php
                        }
                    }
                    if(!$has_lec_messages) {
                        echo '<p style="font-style: italic; color: #64748b;">No Class Representatives have initiated communication with you yet.</p>';
                    }
                    ?>
                </div>
            </div>
            
            <!-- Reply and Documentation Upload block -->
            <div class="card">
                <h3>Reply to CR & Attach Documents</h3>
                <form method="POST" enctype="multipart/form-data" style="margin-top: 1rem;">
                    <div class="form-group">
                        <label>Target Audience (Select CR recipient)</label>
                        <select name="cr_id" required class="form-control">
                            <option value="">-- Choose Targeted CR --</option>
                            <?php foreach($_SESSION['crs'] as $cr): ?>
                                <option value="<?php echo $cr['id']; ?>"><?php echo htmlspecialchars($cr['name']); ?> (<?php echo htmlspecialchars($cr['course']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Response Content</label>
                        <textarea name="message_text" rows="4" required class="form-control" placeholder="Type your reply directions, instructions or feedback references here..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Attach Lecture Document / Assignment / Syllabus (PDF, Word, Images) - Optional</label>
                        <input type="file" name="document" class="form-control">
                    </div>
                    <button type="submit" name="reply_to_cr" class="btn" style="background:#10b981;">Transmit Feedback & Documents</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

</div>

</body>
</html>

