<?php
defined('_SECURE_') or die('Forbidden');

/**
 * Implementation of hook recvsms_process()
 * PlaySMS splits the incoming message into $keyword (first word) and $param (rest of message)
 */
function wait_reply_hook_recvsms_process($sms_datetime, $sms_sender, $keyword, $param = '', $sms_receiver = '', $smsc = '', $raw_message = '') {
    $ret = array();
    $ok = false;
    $c_uid = 0;

    // Reconstruct full incoming message or use the first keyword
    $incoming_text = strtoupper(trim($keyword . ' ' . $param));
    
    // Grab the last 8 digits of the sender's phone number to ignore +213 / 0 differences
    $digits_only = preg_replace('/\D/', '', $sms_sender);
    $sender_suffix = substr($digits_only, -8);

    _log("wait_reply checking sender:" . $sms_sender . " suffix:" . $sender_suffix . " msg:" . $incoming_text, 2, "wait_reply");

    if (strlen($sender_suffix) >= 8) {
        $db_query = "SELECT * FROM " . _DB_PREF_ . "_featureWait_reply 
                     WHERE status = 'WAITING' 
                     AND target_number LIKE '%" . addslashes($sender_suffix) . "' 
                     ORDER BY id DESC LIMIT 1";
        $db_result = dba_query($db_query);

        if ($row = dba_fetch_array($db_result)) {
            $expected_keyword = strtoupper(trim($row['keyword']));

            if ($incoming_text === $expected_keyword) {
                $c_uid = $row['uid'];
                $c_username = user_uid2username($c_uid);
                $unicode = core_detect_unicode($row['message_2']);
                $msg2 = addslashes($row['message_2']);

                _log("wait_reply MATCHED id:" . $row['id'] . " sending Message 2 to:" . $row['target_number'], 2, "wait_reply");

                // Send Message 2
                list($send_ok, $to, $smslog_id, $queue) = sendsms_helper($c_username, $row['target_number'], $msg2, 'text', $unicode, $smsc);

                // Mark conversation as COMPLETED
                $update_query = "UPDATE " . _DB_PREF_ . "_featureWait_reply SET status = 'COMPLETED' WHERE id = '" . $row['id'] . "'";
                dba_query($update_query);

                $ok = true;
            }
        }
    }

    $ret['uid'] = $c_uid;
    $ret['status'] = $ok;
    return $ret;
}
