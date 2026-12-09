<?php
require __DIR__.'/../includes/bootstrap.php'; require __DIR__.'/../includes/layout.php';
$user = require_roles(['admin','hr']); $error = ''; $edit = null;
if (isset($_GET['edit'])) {
    $editId=record_id($_GET['edit']);
    $q=$user['role']==='admin'
        ? db()->prepare("SELECT * FROM users WHERE id=? AND role IN ('employee','hr')")
        : db()->prepare("SELECT * FROM users WHERE id=? AND role='employee'");
    $q->execute([$editId]); $edit=$q->fetch(); if (!$edit) missing();
}
if (post()) {
    check_csrf();
    try {
        $action=$_POST['action'] ?? '';
        if ($action === 'delete') {
            if ($user['role'] !== 'admin') throw new InvalidArgumentException('Only an administrator can delete employees.');
            $q=db()->prepare("DELETE FROM users WHERE id=? AND role IN ('employee','hr')"); $q->execute([record_id($_POST['id'] ?? '')]); if (!$q->rowCount()) missing();
            flash('Employee account and its linked records deleted.'); redirect('admin/employees.php');
        }
        if ($action !== 'save') throw new InvalidArgumentException('Invalid action.');
        $id=empty($_POST['id']) ? null : record_id($_POST['id']);
        $current=null;
        if ($id) {
            $q=$user['role']==='admin'
                ? db()->prepare("SELECT id,role,account_status FROM users WHERE id=? AND role IN ('employee','hr')")
                : db()->prepare("SELECT id,role,account_status FROM users WHERE id=? AND role='employee'");
            $q->execute([$id]); $current=$q->fetch(); if (!$current) missing();
        }
        $name=text_value('full_name',120); $email=text_value('email',180); $phone=text_value('phone',30,false); $dept=text_value('department',100); $gender=text_value('gender',20); $designation=text_value('designation',100); $username=$email; $joined=text_value('join_date',10); $address=text_value('address',1000,false);
        $accountStatus=($user['role']==='admin' || $id) ? text_value('account_status',8) : 'Active';
        if ($dept === '') throw new InvalidArgumentException('Enter a department.');
        if (!in_array($gender,['Male','Female','Other','Prefer not to say'],true)) throw new InvalidArgumentException('Choose a gender option or Prefer not to say.');
        if (!in_array($accountStatus,['Active','Inactive'],true)) throw new InvalidArgumentException('Choose Active or Inactive for the employee account.');
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email address.');
        if (strlen($username)>80) throw new InvalidArgumentException('Email address must be 80 characters or fewer because it is also used as the login username.');
        $date=DateTime::createFromFormat('!Y-m-d',$joined); if (!$date || $date->format('Y-m-d')!==$joined) throw new InvalidArgumentException('Enter a valid joining date.');
        $password=is_string($_POST['password']??null)?$_POST['password']:'';
        if ((!$id || $password!=='') && (strlen($password)<8 || strlen($password)>72)) throw new InvalidArgumentException('Password must contain 8–72 bytes.');
        if ($id) {
            $revokeSessions=$password!=='' || $accountStatus!==$current['account_status'];
            $values=[$name,$email,$phone,$dept,$gender,$designation,$username,$joined,$address,$accountStatus];
            $sql='UPDATE users SET full_name=?,email=?,phone=?,department=?,gender=?,designation=?,username=?,join_date=?,address=?,account_status=?';
            if ($password!=='') { $sql.=',password_hash=?';$values[]=password_hash($password,PASSWORD_DEFAULT); }
            if ($revokeSessions) $sql.=',session_version=session_version+1';
            $values[]=$id;
            $roleCondition=$user['role']==='admin' ? "role IN ('employee','hr')" : "role='employee'";
            $q=db()->prepare($sql.' WHERE id=? AND '.$roleCondition);$q->execute($values);
        } else {
            $q=db()->query("SELECT COALESCE(MAX(CAST(SUBSTRING(employee_code,3) AS UNSIGNED)),0) FROM users WHERE employee_code REGEXP '^EP[0-9]+$'");
            $nextCode=(int)$q->fetchColumn()+1; $code='EP'.str_pad((string)$nextCode,3,'0',STR_PAD_LEFT);
            $q=db()->prepare("INSERT INTO users (role,account_status,employee_code,full_name,email,phone,department,gender,designation,username,join_date,address,password_hash) VALUES ('employee',?,?,?,?,?,?,?,?,?,?,?,?)");
            $q->execute([$accountStatus,$code,$name,$email,$phone,$dept,$gender,$designation,$username,$joined,$address,password_hash($password,PASSWORD_DEFAULT)]);
        }
        flash($id?'Employee updated.':'Employee created. They can log in with the username and password you assigned.'); redirect('admin/employees.php');
    } catch (InvalidArgumentException $e) { $error=$e->getMessage(); }
      catch (PDOException $e) { if ($e->getCode()!=='23000') throw $e; $error='Employee ID, email or username is already in use.'; }
    $edit=$_POST;
}
$search=trim(is_string($_GET['q']??null)?$_GET['q']:'');$q=db()->prepare("SELECT * FROM users WHERE role IN ('employee','hr') AND (full_name LIKE ? OR employee_code LIKE ? OR department LIKE ? OR email LIKE ?) ORDER BY id DESC");$q->execute(array_fill(0,4,'%'.$search.'%'));$rows=$q->fetchAll();
// Load options from the same live tables used by department management. Include
// any legacy department values already assigned to employees so they remain editable.
$departments = db()->query("SELECT name FROM departments UNION SELECT DISTINCT department AS name FROM users WHERE department <> '' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
page_start('Employee Management',$user);
if ($error) echo '<p class="notice error-notice" role="alert">'.h($error).'</p>';
?><section class="card record-form"><h2 class="card-title"><?=empty($edit['id'])?'Add Employee':'Edit Employee'?></h2><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=h($edit['id']??'')?>"><div class="form-grid"><?php
foreach (['employee_code'=>'Employee ID','full_name'=>'Full Name','email'=>'Email','phone'=>'Phone','department'=>'Department','gender'=>'Gender','designation'=>'Designation','username'=>'Login Username','join_date'=>'Joining Date','address'=>'Address'] as $key=>$label) {
    if ($key === 'employee_code') { ?>
        <div class="form-group"><label for="employee_code">Employee ID</label><?php if(!empty($edit['id'])):?><input class="form-control" id="employee_code" value="<?=h($edit['employee_code'])?>" readonly><?php else:?><p class="form-control" id="employee_code">Generated automatically (EP001, EP002, …)</p><?php endif;?></div>
    <?php } elseif ($key === 'department') { ?>
        <div class="form-group"><label for="department">Department</label><select class="form-control" id="department" name="department" required><option value="">Select a department</option><?php foreach ($departments as $department): ?><option value="<?=h($department)?>" <?=($edit['department']??'')===$department?'selected':''?>><?=h($department)?></option><?php endforeach; ?></select></div>
    <?php } elseif ($key === 'gender') { ?>
        <div class="form-group"><label for="gender">Gender</label><select class="form-control" id="gender" name="gender" required><?php foreach (['Male','Female','Other','Prefer not to say'] as $option): ?><option value="<?=h($option)?>" <?=($edit['gender']??'Prefer not to say')===$option?'selected':''?>><?=h($option)?></option><?php endforeach; ?></select><small>Used only to show relevant family-leave request types.</small></div>
    <?php } elseif ($key === 'email' && $user['role']==='admin') { ?>
        <?php input_field($key,$label,$edit[$key]??'', 'email',true); ?>
    <?php } elseif ($key === 'username') { ?>
        <div class="form-group"><label for="username">Login Username</label><input class="form-control" id="username" name="username" value="<?=h($edit['email']??'')?>" placeholder="Same as Email ID" readonly aria-readonly="true"><small>Locked to the Email ID.</small></div>
    <?php } elseif ($key === 'address' && ($user['role']==='admin' || !empty($edit['id']))) { ?>
        <?php input_field($key,$label,$edit[$key]??'', 'text',false); ?>
        <div class="form-group"><label for="account_status">Account Status</label><select class="form-control" id="account_status" name="account_status" required><option value="Active" <?=($edit['account_status']??'Active')==='Active'?'selected':''?>>Active</option><option value="Inactive" <?=($edit['account_status']??'Active')==='Inactive'?'selected':''?>>Inactive</option></select><small>Inactive accounts cannot log in. Changing status signs out their existing sessions.</small></div>
    <?php } else {
        input_field($key,$label,$edit[$key]??'', $key==='email'?'email':($key==='join_date'?'date':'text'),!in_array($key,['phone','address'],true));
    }
}
input_field('password',empty($edit['id'])?'Login Password':'New Password (leave blank to keep current)','', 'password',empty($edit['id']),'minlength="8" maxlength="72" autocomplete="new-password"');
?></div><div class="actions"><button class="btn btn-primary" type="submit">Save Employee</button><a class="btn btn-secondary" href="employees.php">Clear / Cancel</a></div></form></section><section class="card"><form method="get"><label for="search">Search employees</label><div class="actions"><input class="form-control" id="search" name="q" value="<?=h($search)?>" placeholder="Name, ID, email or department"><button class="btn btn-primary">Search</button></div></form><div class="table-container"><table class="table"><thead><tr><th>ID</th><th>Name / Username</th><th>Email / Phone</th><th>Department / Designation</th><th>Joining Date / Address</th><th>Gender</th><th>Account Status</th><th>Actions</th></tr></thead><tbody><?php foreach ($rows as $e): ?><tr><td><?=h($e['employee_code']??'—')?></td><td><?=h($e['full_name'])?><br><?=h($e['role']==='hr'?'HR':'Employee')?> · <?=h($e['username'])?></td><td><?=h($e['email'])?><br><?=h($e['phone'])?></td><td><?=h($e['department'])?><br><?=h($e['designation'])?></td><td><?=h($e['join_date'])?><br><?=h($e['address'])?></td><td><?=h($e['gender'])?></td><td><span class="badge <?=$e['account_status']==='Active'?'badge-success':'badge-danger'?>"><?=h($e['account_status'])?></span></td><td><div class="actions"><?php if(($user['role']==='admin'&&in_array($e['role'],['employee','hr'],true))||($user['role']==='hr'&&$e['role']==='employee')):?><a class="btn btn-primary" href="?edit=<?=(int)$e['id']?>">Edit</a><?php endif;?><?php if($user['role']==='admin'&&in_array($e['role'],['employee','hr'],true)):?><form method="post" data-confirm="Delete this employee account and all linked feedback, salary, attendance and leave records?"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$e['id']?>"><button class="btn btn-danger">Delete</button></form><?php endif;?><?php if($user['role']==='hr'&&$e['role']==='hr'):?>—<?php endif;?></div></td></tr><?php endforeach; if (!$rows): ?><tr><td colspan="8">No employees or HR accounts found.</td></tr><?php endif; ?></tbody></table></div></section><script>document.addEventListener('DOMContentLoaded',function(){var email=document.getElementById('email'),username=document.getElementById('username');if(email&&username){var syncUsername=function(){username.value=email.value;};email.addEventListener('input',syncUsername);syncUsername();}});</script><?php page_end();
