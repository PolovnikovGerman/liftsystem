<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

Class Dashboard_model extends MY_Model
{

    public function __construct()
    {
        parent::__construct();
    }

    public function get_totals($dayview, $weeknum=0, $year=0) {
        if ($dayview =='day') {
            $options = [
                'conversions' => 45,
                'sales' => 16,
                'revenue' => 5448,
                'reviews' => 450,
            ];
            $label = date('l, F j, Y');
        } else {
            $curweek=date('W');
            $curyear=date('Y');
            if ($curweek==$weeknum && $curyear==$year) {
                $weeknum = 0;
                $year = 0;
            }
            if ($weeknum==0) {
                // $label = 'ALL BRANDS THIS WEEK';
                $label = 'THIS WEEK';
                $weeknum = date('W');
                $year = date('Y');
                if (intval(date('m'))==12 && intval($weeknum)==1) {
                    $year = $year + 1;
                }
                $dates = getDatesByWeek($weeknum, $year);
                $nxtweek = 0;
                $nxtnavig = 0;
                $prvweek = $date = strtotime(date("Y-m-d", $dates['start_week']) . " -1 week");
                $prvnavig = 1;
            } else {
                $dates = getDatesByWeek($weeknum, $year);
                $dstart = $dates['start_week'];
                $dend = $dates['end_week'];
                $year = date('Y', $dstart);
                $weekname = '';
                if (date('M', $dstart) != date('M', $dend)) {
                    $weekname .= date('M', $dstart) . '/' . date('M', $dend);
                } else {
                    $weekname .= date('M', $dstart);
                }
                $weekname .= ' ' . date('j', $dstart) . '-' . date('j', $dend);
                $weekname .= ', ' . date('Y', $dend);
                $label = $weekname; // 'M '.date('M j', $dates['start_week']).' - S '.date('M j', $dates['end_week']).' '.$year;
                $nxtweek = strtotime(date("Y-m-d", $dates['start_week']) . " +1 week");;
                $nxtnavig = 1;
                $prvweek = strtotime(date("Y-m-d", $dates['start_week']) . " -1 week");
                $prvnavig = 1;
            }
            $this->db->select('count(order_id) as cnt, sum(revenue) as revenue');
            $this->db->from('ts_orders');
            $this->db->where('order_date >= ', $dates['start_week']);
            $this->db->where('order_date < ', $dates['end_week']);
            $this->db->where('is_canceled',0);
            $res = $this->db->get()->row_array();
            $weekbatch = $this->db->select('count(batch_id) as cnt, sum(batch_amount) as total')->from('ts_order_batches')->where('batch_date >=', $dates['start_week'])->where('batch_date < ', $dates['end_week'])->get()->row_array();
            $visitors = 0;
            $reviews = 0;
            if ($this->config->item('test_server')==1) {
//                $dates['end_week'] = strtotime('05/18/2024');
//                $dates['start_week'] = strtotime('05/11/2024');
                $visitors = ceil(rand(15000, 35000));
                $reviews = ceil(rand(120, 350));
            }
            $leads = $this->db->select('count(lead_id) as leadcnt')->from('ts_leads')->where('unix_timestamp(update_date) >= ', $dates['start_week'])->where('unix_timestamp(update_date) < ', $dates['end_week'])->get()->row_array();
                $options = [
                    'conversions' => 204,
                    'sales' => $res['cnt'],
                    'revenue' => empty($res['revenue']) ? 0 : $res['revenue'],
                    'start_week' => $dates['start_week'],
                    'end_week' => $dates['end_week'],
                    'label' => $label,
                    'currweek' => $dates['start_week'],
                    'prev_week' => $prvweek,
                    'prev_navig' => $prvnavig,
                    'next_week' => $nxtweek,
                    'next_navig' => $nxtnavig,
                    'leads' => $leads['leadcnt'],
                    'visitors' => $visitors,
                    'reviews' => $reviews,
                    'paid' => $weekbatch['cnt']==0 ? 0 : $weekbatch['total'],
                ];
//            }
        }
        return ['data'=>$options, 'label'=>$label];
    }

    public function get_totals_brand($resulttype = 'totals', $curweek = 0) {
        if ($curweek==0) {
            $weeknum = date('W');
            $year = date('Y');
            if (intval(date('m'))==12 && intval($weeknum)==1) {
                $year = $year + 1;
            }
        } else {
            $weeknum = date('W', $curweek);
            $year = date('Y', $curweek);
            if (intval(date('m',$curweek))==12 && intval($weeknum)==1) {
                $year = $year + 1;
            }
        }
        $dates = getDatesByWeek($weeknum, $year);
        // Batches sql
        $this->db->select('order_id, count(batch_id) cnt, sum(batch_amount) paysum');
        $this->db->from('ts_order_batches');
        $this->db->where('batch_term',0);
        $this->db->group_by('order_id');
        $batchsql = $this->db->get_compiled_select();

        $this->db->select('o.brand, count(o.order_id) as cnt, sum(o.revenue) as revenue, sum(b.paysum) as paysum');
        $this->db->from('ts_orders o');
        $this->db->where('o.order_date >= ', $dates['start_week']);
        $this->db->where('o.order_date < ', $dates['end_week']);
        $this->db->where('o.is_canceled',0);
        $this->db->join("({$batchsql}) b",'b.order_id=o.order_id','left');
        $this->db->group_by('brand');
        $res = $this->db->get()->result_array();
        $sbtotal = $srtotal = 0;
        $sbpaym = $srpaym = 0;
        $sborders = $srorders = 0;
        foreach ($res as $row) {
            if ($row['brand']=='SR') {
                $srtotal+=$row['revenue'];
                $srorders+=$row['cnt'];
                $srpaym+=floatval($row['paysum']);
            } else {
                $sbtotal+=$row['revenue'];
                $sborders+=$row['cnt'];
                $sbpaym+=floatval($row['paysum']);
            }
        }
        // Temporary -
        if ($srtotal==0 && $sbtotal==0 && $this->config->item('test_server')==1) {
            $srtotal = 5204;
            $sbtotal = 17405;
            $srpaym = 1522.96;
            $sbpaym = 9872.13;
        }
        if ($sborders==0 && $srorders==0 && $this->config->item('test_server')==1) {
            $sborders = 32;
            $srorders = 20;
        }
        $out = [];
        if ($resulttype=='totals') {
            $totalrevenue = $srtotal + $sbtotal;
            $totalpaym  = $srpaym + $sbpaym;
            $totalunpaid = $totalrevenue - $totalpaym;
            $out = [
                'sbtotal' => $sbtotal,
                'srtotal' => $srtotal,
                'alltotal' => $totalrevenue,
                'sbrevenueperc' => 0,
                'srrevenueperc' => 0,
                'sbpayment' => $sbpaym,
                'srpayment' => $srpaym,
                'allpayment' => $totalpaym,
                'sbpaymentperc' => 0,
                'srpaymentperc' => 0,
                'allpaymentperc' => 0,
                'sbunpaid' => $sbtotal - $sbpaym,
                'srunpaid' => $srtotal - $srpaym,
                'allunpaid' => $totalunpaid,
                'sbunpaidperc' => 0,
                'srunpaidperc' => 0,
                'allunpaidperc' => 0,
            ];
            if ($totalrevenue != 0) {
                $out['sbrevenueperc'] = round($sbtotal/$totalrevenue*100,1);
                $out['srrevenueperc'] = round($srtotal/$totalrevenue*100,1);
                $out['allpaymentperc'] = round($totalpaym / $totalrevenue * 100,1);
                $out['allunpaidperc'] = round($totalunpaid / $totalrevenue * 100, 1);
            }
            if ($sbtotal != 0 ) {
                $out['sbpaymentperc'] = round($sbpaym / $sbtotal * 100, 1);
                $out['sbunpaidperc'] = round($out['sbunpaid'] / $sbtotal * 100,1);
            }
            if ($srtotal != 0 ) {
                $out['srpaymentperc'] = round($srpaym / $srtotal * 100, 1);
                $out['srunpaidperc'] = round($out['srunpaid'] / $srtotal * 100, 1);
            }
//                ''
//            ];
//            $out[] = ['label' => 'Stress Balls', 'value' => MoneyOutput($sbtotal,0)];
//            $out[] = ['label' => 'Stress Relievers', 'value' => MoneyOutput($srtotal,0)];
        } else {
            $out[] = ['label' => 'Stress Balls', 'value' => QTYOutput($sborders,0)];
            $out[] = ['label' => 'Stress Relievers', 'value' => QTYOutput($srorders,0)];
        }
        return $out;
    }

    public function get_total_balance()
    {
        // $this->db->select('customer_name, sum(balance) as debettotal')->from('v_order_balances')->group_by('customer_name')->having('debettotal > 0')->order_by('debettotal','desc');
        $this->db->select('brand, sum(balance) as debettotal')->from('v_order_balances')->where('balance > ',0)->group_by('brand')->order_by('brand');
        // where yearorder >= 2021
        $results = $this->db->get()->result_array();
        $srtotal = $sbtotal = 0;
        foreach ($results as $result) {
            if ($result['brand']=='SR') {
                $srtotal+=$result['debettotal'];
            } else {
                $sbtotal+=$result['debettotal'];
            }
        }
        $out = [];
        $out[] = ['label' => 'Stress Balls', 'value' => MoneyOutput($sbtotal,0)];
        $out[] = ['label' => 'Stress Relievers', 'value' => MoneyOutput($srtotal,0)];
        return $out;
    }

    public function get_debt_totals()
    {
        $this->db->select('count(order_id) cntdebt, sum(balance) as debettotal')->from('v_order_balances')->where('balance > ',0);
        // where yearorder >= 2021
        $res = $this->db->get()->row_array();
        if ($res['cntdebt']==0) {
            return 0;
        } else {
            return $res['debettotal'];
        }
    }

    public function get_cred_totals($weeknum=0, $year=0)
    {
        $curweek=date('W');
        $curyear=date('Y');
        if ($curweek==$weeknum && $curyear==$year) {
            $weeknum = 0;
            $year = 0;
        }
        if ($weeknum==0) {
            // $label = 'ALL BRANDS THIS WEEK';
            $weeknum = date('W');
            $year = date('Y');
            if (intval(date('m'))==12 && intval($weeknum)==1) {
                $year = $year + 1;
            }
            $dates = getDatesByWeek($weeknum, $year);
            $nxtweek = 0;
            $nxtnavig = 0;
            $prvweek = strtotime(date("Y-m-d", $dates['start_week']) . " -1 week");
            $prvnavig = 1;
        } else {
            $dates = getDatesByWeek($weeknum, $year);
            $dstart = $dates['start_week'];
            $dend = $dates['end_week'];
            $year = date('Y', $dstart);
            $nxtweek = strtotime(date("Y-m-d", $dates['start_week']) . " +1 week");;
            $nxtnavig = 1;
            $prvweek = strtotime(date("Y-m-d", $dates['start_week']) . " -1 week");
            $prvnavig = 1;
        }
        $out = [
            'prvweek' => $prvweek,
            'prvnavig' => $prvnavig,
            'nxtweek' => $nxtweek,
            'nxtnavig' => $nxtnavig,
            'weektotal' => 0,
        ];
        // Get total received
        $weekres = $this->db->select('count(batch_id) as cnt, sum(batch_amount) as total')->from('ts_order_batches')->where('batch_date >=', $dates['start_week'])->where('batch_date < ', $dates['end_week'])->get()->row_array();
        if ($weekres['cnt'] > 0) {
            $out['weektotal'] = $weekres['total'];
            return $out;
        }
    }

    public function get_receive_total($curweek)
    {
        if ($curweek==0) {
            $weeknum = date('W');
            $year = date('Y');
            if (intval(date('m'))==12 && intval($weeknum)==1) {
                $year = $year + 1;
            }
        } else {
            $weeknum = date('W', $curweek);
            $year = date('Y', $curweek);
            if (intval(date('m',$curweek))==12 && intval($weeknum)==1) {
                $year = $year + 1;
            }
        }
        $dates = getDatesByWeek($weeknum, $year);
        $this->db->select('o.brand, b.batch_type, DATE_FORMAT(FROM_UNIXTIME(b.batch_date),\'%w\') as dweek, count(b.batch_id) as cnt, sum(b.batch_amount) as total');
        $this->db->from('ts_order_batches b');
        $this->db->join('ts_orders o', 'o.order_id=b.order_id');
        $this->db->where('b.batch_date >= ', $dates['start_week']);
        $this->db->where('b.batch_date < ', $dates['end_week']);
        $this->db->where('b.batch_amount > ', 0);
        $this->db->group_by('o.brand, b.batch_type, dweek');
        $batches = $this->db->get()->result_array();
        $sbtotal = $srtotal = ['total' => 0, '0' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' =>0, '6' => 0,];
        $sbcc = $srcc = ['total' => 0, '0' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' =>0, '6' => 0,];
        $sbach = $srach = ['total' => 0, '0' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' =>0, '6' => 0,];
        $sbcash = $srcash = ['total' => 0, '0' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' =>0, '6' => 0,];
        $sbcheck = $srcheck = ['total' => 0, '0' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' =>0, '6' => 0,];
        $sbinternal = $srinternal = ['total' => 0, '0' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' =>0, '6' => 0,];
        $sbpaypal = $srpaypal = ['total' => 0, '0' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' =>0, '6' => 0,];
        $sbwire = $srwire = ['total' => 0, '0' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' =>0, '6' => 0,];
        $sbwriteoff = $srwriteoff = ['total' => 0, '0' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' =>0, '6' => 0,];
        $sbrefund = $srrefund = ['total' => 0, '0' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' =>0, '6' => 0,];
        $weektotal = ['total' => 0, '0' => 0, '1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' =>0, '6' => 0,];
        foreach ($batches as $batch) {
            $idx = 'cc';
            if ($batch['batch_type']=='ACH') {
                $idx = 'ach';
            } elseif ($batch['batch_type']=='Cash') {
                $idx = 'cash';
            } elseif ($batch['batch_type']=='Check') {
                $idx = 'check';
            } elseif ($batch['batch_type']=='Internal') {
                $idx = 'internal';
            } elseif ($batch['batch_type']=='Paypal') {
                $idx = 'paypal';
            } elseif ($batch['batch_type']=='Wire') {
                $idx = 'wire';
            } elseif ($batch['batch_type']=='WireOff') {
                $idx = 'wireoff';
            }
            if ($batch['brand']=='SR') {
                $srtotal['total']+=$batch['total'];
                $srtotal[$batch['dweek']]+=$batch['total'];
                $datname = 'sr'.$idx;
                $$datname['total']+=$batch['total'];
                $$datname[$batch['dweek']]+=$batch['total'];
            } else {
                $sbtotal['total']+=$batch['total'];
                $sbtotal[$batch['dweek']]+=$batch['total'];
                $datname = 'sb'.$idx;
                $$datname['total']+=$batch['total'];
                $$datname[$batch['dweek']]+=$batch['total'];
            }
            $weektotal['total']+=$batch['total'];
            $weektotal[$batch['dweek']]+=$batch['total'];
        }
        // Refunds
        $this->db->select('o.brand, DATE_FORMAT(FROM_UNIXTIME(b.batch_date),\'%w\') as dweek, count(b.batch_id) as cnt, sum(b.batch_amount) as total');
        $this->db->from('ts_order_batches b');
        $this->db->join('ts_orders o', 'o.order_id=b.order_id');
        $this->db->where('b.batch_date >= ', $dates['start_week']);
        $this->db->where('b.batch_date < ', $dates['end_week']);
        $this->db->where('b.batch_amount < ', 0);
        $this->db->group_by('o.brand, dweek');
        $refunds = $this->db->get()->result_array();
        foreach ($refunds as $refund) {
            if ($refund['brand']=='SR') {
                $srrefund['total']+=$refund['total'];
                $srrefund[$refund['dweek']]+=$refund['total'];
            } else {
                $sbrefund['total']+=$refund['total'];
                $sbrefund[$refund['dweek']]+=$refund['total'];
            }
            $weektotal['total']+=$refund['total'];
            $weektotal[$refund['dweek']]+=$refund['total'];
        }
        $sbdetails = $srdetails = [];
        // SB
        $sbtotals = [
            'label' => 'Stress Balls',
            'total' => $sbtotal['total'],
            '1' => $sbtotal['1'],
            '2' => $sbtotal['2'],
            '3' => $sbtotal['3'],
            '4' => $sbtotal['4'],
            '5' => $sbtotal['5'],
            '6' => $sbtotal['6'],
            '0' => $sbtotal['0'],
        ];
        if ($sbcc['total'] !=0) {
            $sbdetails[]= [
                'label' => 'Credit Card',
                'total' => $sbcc['total'],
                '1' => $sbcc['1'],
                '2' => $sbcc['2'],
                '3' => $sbcc['3'],
                '4' => $sbcc['4'],
                '5' => $sbcc['5'],
                '6' => $sbcc['6'],
                '0' => $sbcc['0'],
            ];
        }
        if ($sbach['total']!=0) {
            $sbdetails[]= [
                'label' => 'ACH',
                'total' => $sbach['total'],
                '1' => $sbach['1'],
                '2' => $sbach['2'],
                '3' => $sbach['3'],
                '4' => $sbach['4'],
                '5' => $sbach['5'],
                '6' => $sbach['6'],
                '0' => $sbach['0'],
            ];
        }
        if ($sbcash['total']!=0) {
            $sbdetails[]= [
                'label' => 'Cash',
                'total' => $sbcash['total'],
                '1' => $sbcash['1'],
                '2' => $sbcash['2'],
                '3' => $sbcash['3'],
                '4' => $sbcash['4'],
                '5' => $sbcash['5'],
                '6' => $sbcash['6'],
                '0' => $sbcash['0'],
            ];
        }
        if ($sbcheck['total']!=0) {
            $sbdetails[]= [
                'label' => 'Check',
                'total' => $sbcheck['total'],
                '1' => $sbcheck['1'],
                '2' => $sbcheck['2'],
                '3' => $sbcheck['3'],
                '4' => $sbcheck['4'],
                '5' => $sbcheck['5'],
                '6' => $sbcheck['6'],
                '0' => $sbcheck['0'],
            ];
        }
        if ($sbinternal['total']!=0) {
            $sbdetails[]= [
                'label' => 'Internal',
                'total' => $sbinternal['total'],
                '1' => $sbinternal['1'],
                '2' => $sbinternal['2'],
                '3' => $sbinternal['3'],
                '4' => $sbinternal['4'],
                '5' => $sbinternal['5'],
                '6' => $sbinternal['6'],
                '0' => $sbinternal['0'],
            ];
        }
        if ($sbpaypal['total']!=0) {
            $sbdetails[]= [
                'label' => 'Internal',
                'total' => $sbpaypal['total'],
                '1' => $sbpaypal['1'],
                '2' => $sbpaypal['2'],
                '3' => $sbpaypal['3'],
                '4' => $sbpaypal['4'],
                '5' => $sbpaypal['5'],
                '6' => $sbpaypal['6'],
                '0' => $sbpaypal['0'],
            ];
        }
        if ($sbwire['total']!=0) {
            $sbdetails[]= [
                'label' => 'Wire',
                'total' => $sbwire['total'],
                '1' => $sbwire['1'],
                '2' => $sbwire['2'],
                '3' => $sbwire['3'],
                '4' => $sbwire['4'],
                '5' => $sbwire['5'],
                '6' => $sbwire['6'],
                '0' => $sbwire['0'],
            ];
        }
        if ($sbwriteoff['total']!=0) {
            $sbdetails[]= [
                'label' => 'WriteOff',
                'total' => $sbwriteoff['total'],
                '1' => $sbwriteoff['1'],
                '2' => $sbwriteoff['2'],
                '3' => $sbwriteoff['3'],
                '4' => $sbwriteoff['4'],
                '5' => $sbwriteoff['5'],
                '6' => $sbwriteoff['6'],
                '0' => $sbwriteoff['0'],
            ];
        }
        if ($sbrefund['total']!=0) {
            $sbdetails[]= [
                'label' => 'Refund',
                'total' => $sbrefund['total'],
                '1' => $sbrefund['1'],
                '2' => $sbrefund['2'],
                '3' => $sbrefund['3'],
                '4' => $sbrefund['4'],
                '5' => $sbrefund['5'],
                '6' => $sbrefund['6'],
                '0' => $sbrefund['0'],
            ];
        }
        // SR
        // if ($srtotal['total'] !=0) {
            $srtotals = [
                'label' => 'Stress Relievers',
                'total' => $srtotal['total'],
                '1' => $srtotal['1'],
                '2' => $srtotal['2'],
                '3' => $srtotal['3'],
                '4' => $srtotal['4'],
                '5' => $srtotal['5'],
                '6' => $srtotal['6'],
                '0' => $srtotal['0'],
            ];
        // }
        if ($srcc['total'] !=0) {
            $srdetails[]= [
                'label' => 'Credit Card',
                'total' => $srcc['total'],
                '1' => $srcc['1'],
                '2' => $srcc['2'],
                '3' => $srcc['3'],
                '4' => $srcc['4'],
                '5' => $srcc['5'],
                '6' => $srcc['6'],
                '0' => $srcc['0'],
            ];
        }
        if ($srach['total']!=0) {
            $srdetails[]= [
                'label' => 'ACH',
                'total' => $srach['total'],
                '1' => $srach['1'],
                '2' => $srach['2'],
                '3' => $srach['3'],
                '4' => $srach['4'],
                '5' => $srach['5'],
                '6' => $srach['6'],
                '0' => $srach['0'],
            ];
        }
        if ($srcash['total']!=0) {
            $srdetails[]= [
                'label' => 'Cash',
                'total' => $srcash['total'],
                '1' => $srcash['1'],
                '2' => $srcash['2'],
                '3' => $srcash['3'],
                '4' => $srcash['4'],
                '5' => $srcash['5'],
                '6' => $srcash['6'],
                '0' => $srcash['0'],
            ];
        }
        if ($srcheck['total']!=0) {
            $srdetails[]= [
                'label' => 'Check',
                'total' => $srcheck['total'],
                '1' => $srcheck['1'],
                '2' => $srcheck['2'],
                '3' => $srcheck['3'],
                '4' => $srcheck['4'],
                '5' => $srcheck['5'],
                '6' => $srcheck['6'],
                '0' => $srcheck['0'],
            ];
        }
        if ($srinternal['total']!=0) {
            $srdetails[]= [
                'label' => 'Internal',
                'total' => $srinternal['total'],
                '1' => $srinternal['1'],
                '2' => $srinternal['2'],
                '3' => $srinternal['3'],
                '4' => $srinternal['4'],
                '5' => $srinternal['5'],
                '6' => $srinternal['6'],
                '0' => $srinternal['0'],
            ];
        }
        if ($srpaypal['total']!=0) {
            $sedetails[]= [
                'label' => 'Paypal',
                'total' => $srpaypal['total'],
                '1' => $srpaypal['1'],
                '2' => $srpaypal['2'],
                '3' => $srpaypal['3'],
                '4' => $srpaypal['4'],
                '5' => $srpaypal['5'],
                '6' => $srpaypal['6'],
                '0' => $srpaypal['0'],
            ];
        }
        if ($srwire['total']!=0) {
            $srdetails[]= [
                'label' => 'Wire',
                'total' => $srwire['total'],
                '1' => $srwire['1'],
                '2' => $srwire['2'],
                '3' => $srwire['3'],
                '4' => $srwire['4'],
                '5' => $srwire['5'],
                '6' => $srwire['6'],
                '0' => $srwire['0'],
            ];
        }
        if ($srwriteoff['total']!=0) {
            $srdetails[]= [
                'label' => 'WriteOff',
                'total' => $srwriteoff['total'],
                '1' => $srwriteoff['1'],
                '2' => $srwriteoff['2'],
                '3' => $srwriteoff['3'],
                '4' => $srwriteoff['4'],
                '5' => $srwriteoff['5'],
                '6' => $srwriteoff['6'],
                '0' => $srwriteoff['0'],
            ];
        }
        if ($srrefund['total']!=0) {
            $srdetails[]= [
                'label' => 'Refund',
                'total' => $srrefund['total'],
                '1' => $srrefund['1'],
                '2' => $srrefund['2'],
                '3' => $srrefund['3'],
                '4' => $srrefund['4'],
                '5' => $srrefund['5'],
                '6' => $srrefund['6'],
                '0' => $srrefund['0'],
            ];
        }
        return ['srtotals' => $srtotals, 'srdetails' => $srdetails, 'sbtotals' => $sbtotals, 'sbdetails' => $sbdetails, 'weektotal' => $weektotal];
    }

    public function get_leadvisits_week($curweek)
    {
        $weeknum = date('W', $curweek);
        $year = date('Y', $curweek);
        $dates = getDatesByWeek($weeknum, $year);
        // Temporary
        if ($this->config->item('test_server')==1) {
            $dates['start_week'] = strtotime('2024-05-11');
            $dates['end_week'] = strtotime('2024-05-18');
        }
        $srleads = [
            '0' => 0,
            '1' => 0,
            '2' => 0,
            '3' => 0,
            '4' => 0,
            '5' => 0,
            '6' => 0,
        ];
        $srleadtotal = 0;
        $btleads = [
            '0' => 0,
            '1' => 0,
            '2' => 0,
            '3' => 0,
            '4' => 0,
            '5' => 0,
            '6' => 0,
        ];
        $btleadtotal = 0;
        $leaddats = [
            '0' => 0,
            '1' => 0,
            '2' => 0,
            '3' => 0,
            '4' => 0,
            '5' => 0,
            '6' => 0,
        ];
        $this->db->select('brand, date_format(update_date,\'%w\') as dayweek, count(lead_id) as cnt')->from('ts_leads')->where('unix_timestamp(update_date) >= ', $dates['start_week'])->where('unix_timestamp(update_date) <= ', $dates['end_week'])->group_by('brand, dayweek');
        $leads = $this->db->get()->result_array();
        foreach ($leads as $lead) {
            if ($lead['brand']=='SR') {
                $srleadtotal+=$lead['cnt'];
                $srleads[$lead['dayweek']]+=$lead['cnt'];
            } else {
                $btleadtotal+=$lead['cnt'];
                $btleads[$lead['dayweek']]+=$lead['cnt'];
            }
            $leaddats[$lead['dayweek']]+=$lead['cnt'];
        }
        $srvisittotal = 0;
        $srvisits = [
            '0' => 0,
            '1' => 0,
            '2' => 0,
            '3' => 0,
            '4' => 0,
            '5' => 0,
            '6' => 0,
        ];
        $btvisittotal = 0;
        $btvisits = [
            '0' => 0,
            '1' => 0,
            '2' => 0,
            '3' => 0,
            '4' => 0,
            '5' => 0,
            '6' => 0,
        ];
        $visitors = [
            '0' => 0,
            '1' => 0,
            '2' => 0,
            '3' => 0,
            '4' => 0,
            '5' => 0,
            '6' => 0,
        ];
        if ($this->config->item('test_server')==1) {
            for ($i=0; $i<7; $i++) {
                $btvisits[$i] = ceil(rand(500,2000));
                $btvisittotal+=$btvisits[$i];
                $srvisits[$i] = ceil(rand(500,2000));
                $srvisittotal+=$srvisits[$i];
                $visitors[$i]+=$srvisits[$i]+$btvisits[$i];
            }
        }
        /* Reviews */
        $srreviewtotal = 0;
        $srreviews = [
            '0' => 0,
            '1' => 0,
            '2' => 0,
            '3' => 0,
            '4' => 0,
            '5' => 0,
            '6' => 0,
        ];
        $btreviewtotal= 0;
        $btreviews = [
            '0' => 0,
            '1' => 0,
            '2' => 0,
            '3' => 0,
            '4' => 0,
            '5' => 0,
            '6' => 0,
        ];
        $reviews = [
            '0' => 0,
            '1' => 0,
            '2' => 0,
            '3' => 0,
            '4' => 0,
            '5' => 0,
            '6' => 0,
        ];
        if ($this->config->item('test_server')==1) {
            for ($i=0; $i<7; $i++) {
                $btreviews[$i] = ceil(rand(500,2000));
                $btreviewtotal+=$btvisits[$i];
                $srreviews[$i] = ceil(rand(500,2000));
                $srreviewtotal+=$srvisits[$i];
                $reviews[$i]+=$srvisits[$i]+$btvisits[$i];
            }
        }

        $out = [
            'btleads' => $btleads,
            'btleadtotal' => $btleadtotal,
            'srleads' => $srleads,
            'srleadtotal' => $srleadtotal,
            'leadtotal' => $btleadtotal+$srleadtotal,
            'leads' => $leaddats,
            'btvisits' => $btvisits,
            'btvisittotal' => $btvisittotal,
            'srvisits' => $srvisits,
            'srvisittotal' => $srvisittotal,
            'visittotal' => $btvisittotal+$srvisittotal,
            'visitors' => $visitors,
            'btreviews' => $btreviews,
            'btreviewtotal' => $btreviewtotal,
            'srreviews' => $srreviews,
            'srreviewtotal' => $srreviewtotal,
            'reviews' => $reviews,
            'reviewstotal' => $btreviewtotal+$srreviewtotal,
        ];
        return $out;
    }
}
?>