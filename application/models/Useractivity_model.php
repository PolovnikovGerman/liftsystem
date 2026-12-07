<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

Class Useractivity_model extends MY_Model
{

    public function __construct()
    {
        parent::__construct();
    }

    public function addactivity($user_id, $action='', $activity=0) {
        $user_ip=$this->input->ip_address();
        $url = current_url();
        $this->db->set('user_id', $user_id);
        $this->db->set('user_ip', $user_ip);
        $this->db->set('user_url', $url);
        if (!empty($action)) {
            $this->db->set('action', substr($action,0,255));
        }
        $this->db->set('action_time', time());
        $this->db->set('activity', $activity);
        $this->db->insert('ts_user_activities');
        return $this->db->insert_id();
    }

    public function get_user_filter() {
        $this->db->select('user_id, user_name');
        $this->db->from('users');
        $this->db->order_by('user_name');
        $res = $this->db->get()->result_array();
        return $res;
    }

    public function get_count_logrecords($option=[]) {
        $this->db->select('count(user_activity_id) as cnt');
        $this->db->from('ts_user_activities');
        if (isset($option['user_id'])) {
            $this->db->where('user_id', $option['user_id']);
        }
        if (isset($option['start_date'])) {
            $this->db->where('action_time >= ', $option['start_date']);
        }
        if (isset($option['finish_date'])) {
            $this->db->where('action_time < ', $option['finish_date']);
        }
        if (isset($options['action'])) {
            $this->db->like('l.action', $options['action'],'both');
        }
        $res = $this->db->get()->row_array();
        return $res['cnt'];
    }

    public function get_actions_log($options=[]) {
        $start = $options['start']; // * ($options['display']);
        $offset = $options['display'];
        $this->db->select('u.user_name, l.user_activity_id, l.user_ip, l.action, l.details, date_format(from_unixtime(l.action_time),\'%m/%d/%y %H:%i:%s\') as action_time, date_format(from_unixtime(l.action_time),\'%m/%d/%y\') as action_date, l.user_url');
        $this->db->from('ts_user_activities l');
        $this->db->join('users u','u.user_id=l.user_id');
        if (isset($options['user_id'])) {
            $this->db->where('l.user_id', $options['user_id']);
        }
        if (isset($options['start_date'])) {
            $this->db->where('l.action_time >= ', $options['start_date']);
        }
        if (isset($options['finish_date'])) {
            $this->db->where('action_time < ', $options['finish_date']);
        }
        if (isset($options['action'])) {
            $this->db->like('l.action', $options['action'],'both');
        }
        if (isset($options['order_by'])) {
            if (isset($options['direct'])) {
                $this->db->order_by($options['order_by'], $options['direct']);
            } else {
                $this->db->order_by($options['order_by']);
            }
        } else {
            $this->db->order_by('l.user_activity_id');
        }
        $this->db->limit($offset, $start);
        $res = $this->db->get()->result_array();
        return $res;
    }

    public function get_activity_details($activity)
    {
        $out = ['result' => $this->error_result, 'msg' => 'User Activity Not Found'];
        $this->db->select('u.user_name, l.user_activity_id, l.user_ip, l.action, date_format(from_unixtime(l.action_time),\'%m/%d/%y %H:%i:%s\') as action_time');
        $this->db->from('ts_user_activities l');
        $this->db->join('users u','u.user_id=l.user_id');
        $this->db->where('l.user_activity_id', $activity);
        $res = $this->db->get()->row_array();
        if (ifset($res, 'user_activity_id',0)==$activity) {
            $out['result'] = $this->success_result;
            $details = $this->db->select('*')->from('ts_useractivity_details')->where('activity_id', $activity)->get()->result_array();
            $out['details'] = $details;
            $out['title'] = $res['action'].' '.$res['action_time'].' by '.$res['user_name'];
        }
        return $out;
    }

    public function addactivity_details($changes, $logid)
    {
        foreach ($changes as $change) {
            $this->db->set('activity_id', $logid);
            $this->db->set('entity', $change['entity']);
            $this->db->set('field', $change['field']);
            $this->db->set('old_value', substr($change['old_value'],0,255));
            $this->db->set('new_value', substr($change['new_value'],0,255));
            $this->db->insert('ts_useractivity_details');
        }
        if (count($changes) > 0) {
            $this->db->where('user_activity_id', $logid);
            $this->db->set('details',1);
            $this->db->update('ts_user_activities');
        }
        return true;
    }
}