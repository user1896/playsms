<?php
defined('_SECURE_') or die('Forbidden');

if (!auth_isvalid()) {
    auth_block();
}

switch (_OP_) {
    case 'wait_reply':
        $uid = (int)$user_config['uid'];
        $form_action = _u('index.php?app=main&inc=feature_wait_reply&op=wait_reply_send');
        $csrf = _CSRF_FORM_;

        // Render initial rows immediately on page load
        $initial_rows = "";
        $q = "SELECT * FROM " . _DB_PREF_ . "_featureWait_reply WHERE uid='" . $uid . "' ORDER BY id DESC LIMIT 10";
        $res = dba_query($q);
        while ($r = dba_fetch_array($res)) {
            $color = ($r['status'] == 'COMPLETED') ? 'green' : 'orange';
            $initial_rows .= "<tr>
                <td>" . htmlspecialchars($r['target_number']) . "</td>
                <td>" . htmlspecialchars($r['keyword']) . "</td>
                <td style='color:" . $color . ";'><strong>" . htmlspecialchars($r['status']) . "</strong></td>
            </tr>";
        }

        $content = _dialog() . "
            <h2>" . _('Send SMS & Wait for Keyword Reply') . "</h2>
            <form action='{$form_action}' method='post'>
                {$csrf}
                <table class='playsms-table'>
                    <tr>
                        <td class='label-sizer'>" . _('Recipient Number') . "</td>
                        <td><input type='text' name='target_number' placeholder='+213...' required></td>
                    </tr>
                    <tr>
                        <td>" . _('Message 1 (Initial SMS)') . "</td>
                        <td><textarea name='message_1' rows='3' cols='40' required></textarea></td>
                    </tr>
                    <tr>
                        <td>" . _('Expected Reply Keyword') . "</td>
                        <td><input type='text' name='keyword' value='YES' required></td>
                    </tr>
                    <tr>
                        <td>" . _('Message 2 (Follow-up SMS)') . "</td>
                        <td><textarea name='message_2' rows='3' cols='40' required></textarea></td>
                    </tr>
                </table>
                <p><input type='submit' class='button' value='" . _('Send Message 1') . "'></p>
            </form>

            <h3>" . _('Recent Sequences') . "</h3>
            <table class='playsms-table-list'>
                <thead>
                    <tr>
                        <th>" . _('Number') . "</th>
                        <th>" . _('Keyword') . "</th>
                        <th>" . _('Status') . "</th>
                    </tr>
                </thead>
                <tbody id='sequence-tbody'>
                    {$initial_rows}
                </tbody>
            </table>

            <script>
                let lastData = '';

                function checkStatusUpdates() {
                    fetch('plugin/feature/wait_reply/api.php?uid={$uid}')
                        .then(res => res.json())
                        .then(rows => {
                            const currentData = JSON.stringify(rows);
                            // Only update the table if something actually changed
                            if (lastData !== '' && currentData !== lastData) {
                                let html = '';
                                rows.forEach(r => {
                                    const color = r.status === 'COMPLETED' ? 'green' : 'orange';
                                    html += '<tr>' +
                                        '<td>' + r.target_number + '</td>' +
                                        '<td>' + r.keyword + '</td>' +
                                        '<td style=\"color:' + color + ';\"><strong>' + r.status + '</strong></td>' +
                                    '</tr>';
                                });
                                document.getElementById('sequence-tbody').innerHTML = html;
                            }
                            lastData = currentData;
                        })
                        .catch(err => console.error('Status check failed:', err));
                }

                // Grab initial snapshot and check every 3 seconds
                checkStatusUpdates();
                setInterval(checkStatusUpdates, 3000);
            </script>
        ";
        _p($content);
        break;

    case 'wait_reply_send':
        $target_number = trim($_POST['target_number']);
        $message_1     = trim($_POST['message_1']);
        $keyword       = strtoupper(trim($_POST['keyword']));
        $message_2     = trim($_POST['message_2']);

        if ($target_number && $message_1 && $keyword && $message_2) {
            $db_query = "INSERT INTO " . _DB_PREF_ . "_featureWait_reply 
                (uid, target_number, message_1, message_2, keyword, status, c_timestamp) 
                VALUES ('" . $user_config['uid'] . "', '" . addslashes($target_number) . "', '" . addslashes($message_1) . "', '" . addslashes($message_2) . "', '" . addslashes($keyword) . "', 'WAITING', '" . time() . "')";
            
            if (dba_insert_id($db_query)) {
                list($ok, $to, $smslog_id, $queue) = sendsms_helper($user_config['username'], $target_number, $message_1);
                if ($ok[0]) {
                    $_SESSION['dialog']['info'][] = _('Message 1 sent! Waiting for reply: ') . $keyword;
                } else {
                    $_SESSION['dialog']['danger'][] = _('Saved to queue, but Message 1 failed to send.');
                }
            }
        } else {
            $_SESSION['dialog']['danger'][] = _('Please fill in all fields.');
        }

        header("Location: " . _u('index.php?app=main&inc=feature_wait_reply&op=wait_reply'));
        exit();
        break;
}
