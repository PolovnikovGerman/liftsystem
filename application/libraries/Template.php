<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Template
{

    var $CI;
    var $config;
    var $template;
    var $master;
    var $regions = array(
        '_scripts' => array(),
        '_styles' => array(),
        '_title' => ''
    );
    var $output;
    var $js = array();
    var $css = array();
    var $parser = 'parser';
    var $parser_method = 'parse';
    var $parse_template = FALSE;
    private $error_result = 0;
    private $success_result = 1;

    function __construct() {
        $this->CI=&get_instance();
    }

    public function prepare_public_page($options) {
        $dat = array();
        $styles=[];
        if (isset($options['styles'])) {
            $styles=$options['styles'];
        }
        if ($_SERVER['SERVER_NAME']=='lifttest.stressballs.com') {
            $styles[]=array('style'=>'/css/page_view/testsite_view.css');
        }
        $scripts=[];
        if (isset($options['scripts'])) {
            $scripts=$options['scripts'];
        }

        $pagetitle = (isset($options['title']) ? $options['title'] : 'System');

        $head_options=[
            'styles'=>$styles,
            'scripts'=>$scripts,
            'title' => $pagetitle,
        ];


        $dat['head'] = $this->CI->load->view('public_pages/head_view', $head_options, TRUE);

        return $dat;

    }
    public function prepare_pagecontent($options = []) {
        $dat = [];
        $this->CI->load->model('dashboard_model');
        $this->CI->load->model('menuitems_model');
        $this->CI->load->model('user_model');
        $total_view = '';
        $userchk = $this->CI->user_model->current_user();
        if ($userchk['result']==1) {
            $userdat = $userchk['data'];
            if ($userdat['user_logged_in']=='masteradmin') {
                $total_options = $this->CI->dashboard_model->get_totals('week');
                $total_view = $this->CI->load->view('page_modern/dashboard_total_view', $total_options, TRUE);
            }
        }
        $brands = $this->CI->menuitems_model->get_userbrands($userdat['id']);
        $styles=[];
        if (isset($options['styles'])) {
            $styles=$options['styles'];
        }
        if ($this->CI->config->item('test_server')) {
            $styles[]=array('style'=>'/css/page_view/testsite_view.css');
        }
        $scripts=[];
        if (isset($options['scripts'])) {
            $scripts=$options['scripts'];
        }
        if (isset($options['brand'])) {
            $brand = $options['brand'];
        } else {
            $brand  = $this->CI->menuitems_model->get_current_brand();
        }
        $mobpermissions = $this->CI->menuitems_model->get_user_mobpermissions($options['user_id']);
        $admin_permission = 0;
        $adminchk = $this->CI->menuitems_model->get_menuitem('/admin');
        $admin_old = 1;
        if ($adminchk['result']==$this->success_result) {
            $admin_permissionchk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $adminchk['menuitem']['menu_item_id']);
            if ($admin_permissionchk['result']==$this->success_result && $admin_permissionchk['permission']>0) {
                $admin_permission = 1;
                $admin_old = $adminchk['menuitem']['newver'];
            }
        }
        // Inventory
        $inventory_permissions = 0;
        $inventory_old = 1;
        $inventorychk = $this->CI->menuitems_model->get_menuitem('#printshopinventview',0, $brand);
        if ($inventorychk['result']==$this->success_result) {
            $inventorypermischk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $inventorychk['menuitem']['menu_item_id']);
            if ($inventorypermischk['result']==$this->success_result && $inventorypermischk['permission']>0) {
                $inventory_old = $inventorychk['menuitem']['newver'];
                $inventory_permissions = 1;
            }
        }
        // Reports
        $reports_permissions = 0;
        // $reports_old = 1;
        $reportchk = $this->CI->menuitems_model->get_menuitem('/analytics',0, $brand);
        if ($reportchk['result']==$this->success_result) {
            $report_permissionchk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $reportchk['menuitem']['menu_item_id']);
            if ($report_permissionchk['result']==$this->success_result && $report_permissionchk['permission']>0) {
                $reports_permissions = 1;
                // $reports_old = $reportchk['menuitem']['newver'];
            }
        }

        // Balance
        $debt_permissions = 0;
        $debt_total = 0;
        // $cred_options = [];
        $debtviewchk = $this->CI->menuitems_model->get_menuitem('#accreceiv',0, $brand);
        if ($debtviewchk['result']==$this->success_result) {
            $debtpermischk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $debtviewchk['menuitem']['menu_item_id']);
            if ($debtpermischk['result']==$this->success_result && $debtpermischk['permission']>0) {
                $debt_permissions = 1;
                $this->CI->load->model('dashboard_model');
                $debt_total = $this->CI->dashboard_model->get_debt_totals();
                // $cred_options = $this->CI->dashboard_model->get_cred_totals();
            }
        }
        // Mailer permission
        $mailbox_permission = 0;
        $mailchk = $this->CI->menuitems_model->get_menuitem('/mailbox');
        if ($mailchk['result']==$this->success_result) {
            $mail_permissionchk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $mailchk['menuitem']['menu_item_id']);
            if ($mail_permissionchk['result']==$this->success_result && $mail_permissionchk['permission']>0) {
                $mailbox_permission = 1;
            }
        }

        $pagetitle = (isset($options['title']) ? '::'.$options['title'] : '');
        $gmaps = 0;
        if (!empty($this->CI->config->item('google_map_key'))) {
            $gmaps = ifset($options, 'gmaps', 0);
        }
        $head_options=[
            'styles'=>$styles,
            'scripts'=>$scripts,
            'title' => ($this->CI->config->item('system_name').$pagetitle),
            'gmaps' => $gmaps,
            'googlefont' => ifset($options,'googlefont', 0),
        ];
        if (isset($options['outscripts'])) {
            $head_options['outscripts'] = $options['outscripts'];
        }
//        if (ifset($options,'adaptive',0)==1) {
//            $head_options['menu'] = $mobpermissions;
//            $head_options['activelnk'] = (isset($options['activelnk']) ? $options['activelnk'] : '');
//            $dat['head_view'] = $this->CI->load->view('page/head_adaptive_view', $head_options, TRUE);
//        } else {
            $dat['head_view'] = $this->CI->load->view('page_modern/head_view', $head_options, TRUE);
//        }

        $showhidemenu = 0;
        if (isset($options['showhidemenu'])) {
            $showhidemenu = $options['showhidemenu'];
        }

        $topmenu_options = [
            'user_name' => $userdat['first_name'],
            'activelnk' => (isset($options['activelnk']) ? $options['activelnk'] : ''),
            'total_view' => $total_view,
            'adminchk' => $admin_permission,
            'adminold' => $admin_old,
            'inventorychk' => $inventory_permissions,
            'inventoryold' => $inventory_old,
            'reportchk' => $reportchk,
            'test_server' => $this->CI->config->item('test_server'),
            'brand' => $brand,
            'brands' => $brands,
            'usrrole' => $userdat['user_logged_in'],
            'debtpermiss' => $debt_permissions,
            'debttotal' => $debt_total,
//             'cred_options' => $cred_options,
            'mailboxchk' => $mailbox_permission,
            'showhidemenu' => $showhidemenu,
        ];
//        if (ifset($options,'adaptive',0)==1) {
//            $dat['header_view'] = $this->CI->load->view('page/header_adaptive_view', $topmenu_options, TRUE);
//        } else {
            $dat['header_view'] = $this->CI->load->view('page_modern/header_view', $topmenu_options, TRUE);
//        }
        $brandclass = ($brand=='SB' ? 'stressballs' : ($brand=='SR' ? 'relievers' : 'sigmasystem'));
        $leftoptions = [
            'brand' => $brand,
            'brandclass' => $brandclass,
            'activelnk'=>(isset($options['activelnk']) ? $options['activelnk'] : ''),
            'permissions' => $this->CI->menuitems_model->get_user_permissions($options['user_id'], $brand),
            'showhidemenu' => $showhidemenu,
        ];
        $dat['main_menu'] = $this->CI->load->view('page_modern/main_menu_view', $leftoptions, TRUE);
        $dat['brandclass'] = $brandclass;
        return $dat;
    }
    public function prepare_pagecontent_old($options=[]) {
        $dat = array();
        $this->CI->load->model('dashboard_model');
        $this->CI->load->model('menuitems_model');
        $this->CI->load->model('user_model');
        $total_view = '';
        $userchk = $this->CI->user_model->current_user();
        if ($userchk['result']==1) {
            $userdat = $userchk['data'];
            if ($userdat['user_logged_in']=='masteradmin') {
                $total_options = $this->CI->dashboard_model->get_totals('week');
                $total_view = $this->CI->load->view('page/dashboard_total_view', $total_options, TRUE);
            }
        }
        $brands = $this->CI->menuitems_model->get_userbrands($userdat['id']);
        $styles=[];
        if (isset($options['styles'])) {
            $styles=$options['styles'];
        }
        if ($this->CI->config->item('test_server')) {
            $styles[]=array('style'=>'/css/page_view/testsite_view.css');
        }
        $scripts=[];
        if (isset($options['scripts'])) {
            $scripts=$options['scripts'];
        }
        $brand  = $this->CI->menuitems_model->get_current_brand();
        // Build left menu
//        $menu_options = [
//            'activelnk'=>(isset($options['activelnk']) ? $options['activelnk'] : ''),
//            'permissions' => $this->CI->menuitems_model->get_user_permissions($options['user_id'], $brand),
//        ];
        // $menu_view = $this->CI->load->view('page/menu_new_view', $menu_options, TRUE);
        // Mobile menu
        $mobpermissions = $this->CI->menuitems_model->get_user_mobpermissions($options['user_id']);
        // Admin and Alerts
        $admin_permission = 0;
        $adminchk = $this->CI->menuitems_model->get_menuitem('/admin');
        $admin_old = 1;
        if ($adminchk['result']==$this->success_result) {
            $admin_permissionchk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $adminchk['menuitem']['menu_item_id']);
            if ($admin_permissionchk['result']==$this->success_result && $admin_permissionchk['permission']>0) {
                $admin_permission = 1;
                $admin_old = $adminchk['menuitem']['newver'];
            }
        }
        // Reports
        $reports_permissions = 0;
        $reports_old = 1;
        $reportchk = $this->CI->menuitems_model->get_menuitem('/analytics',0, $brand);

        if ($reportchk['result']==$this->success_result) {
            $report_permissionchk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $reportchk['menuitem']['menu_item_id']);
            if ($report_permissionchk['result']==$this->success_result && $report_permissionchk['permission']>0) {
                $reports_permissions = 1;
                $reports_old = $reportchk['menuitem']['newver'];
            }
        }
        // Resources
        $resource_permissions = 0;
        $resource_old = 1;
        $resourcechk = $this->CI->menuitems_model->get_menuitem('/resources',0, $brand);

        if ($resourcechk['result']==$this->success_result) {
            $resource_permissionchk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $resourcechk['menuitem']['menu_item_id']);
            if ($resource_permissionchk['result']==$this->success_result && $resource_permissionchk['permission']>0) {
                $resource_permissions = 1;
                $resource_old = $resourcechk['menuitem']['newver'];
            }
        }

        // Inventory
        $inventory_permissions = 0;
        $inventory_old = 1;
        $inventorychk = $this->CI->menuitems_model->get_menuitem('#printshopinventview',0, $brand);
        if ($inventorychk['result']==$this->success_result) {
            $inventorypermischk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $inventorychk['menuitem']['menu_item_id']);
            if ($inventorypermischk['result']==$this->success_result && $inventorypermischk['permission']>0) {
                $inventory_old = $inventorychk['menuitem']['newver'];
                $inventory_permissions = 1;
            }
        }
        // Balance
        $debt_permissions = 0;
        $debt_total = 0;
        $debtviewchk = $this->CI->menuitems_model->get_menuitem('#accreceiv',0, $brand);
        if ($debtviewchk['result']==$this->success_result) {
            $debtpermischk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $debtviewchk['menuitem']['menu_item_id']);
            if ($debtpermischk['result']==$this->success_result && $debtpermischk['permission']>0) {
                $debt_permissions = 1;
                $this->CI->load->model('dashboard_model');
                $debt_total = $this->CI->dashboard_model->get_debt_totals();
            }
        }

        $pagetitle = (isset($options['title']) ? '::'.$options['title'] : '');
        $gmaps = 0;
        if (!empty($this->CI->config->item('google_map_key'))) {
            $gmaps = ifset($options, 'gmaps', 0);
        }
        $head_options=[
            'styles'=>$styles,
            'scripts'=>$scripts,
            'title' => ($this->CI->config->item('system_name').$pagetitle),
            'gmaps' => $gmaps,
            'googlefont' => ifset($options,'googlefont', 0),
        ];
        if (isset($options['outscripts'])) {
            $head_options['outscripts'] = $options['outscripts'];
        }
        if (ifset($options,'adaptive',0)==1) {
            $head_options['menu'] = $mobpermissions;
            $head_options['activelnk'] = (isset($options['activelnk']) ? $options['activelnk'] : '');
            $dat['head_view'] = $this->CI->load->view('page/head_adaptive_view', $head_options, TRUE);
        } else {
            $dat['head_view'] = $this->CI->load->view('page/head_view', $head_options, TRUE);
        }


        $topmenu_options = [
            'user_name' => $userdat['first_name'],
            'activelnk' => (isset($options['activelnk']) ? $options['activelnk'] : ''),
            'total_view' => $total_view,
            // 'menu_view' => $menu_view,
            'adminchk' => $admin_permission,
            'adminold' => $admin_old,
            'reportchk' => $reports_permissions,
            'reportsold' => $reports_old,
            'resourcechk' => $resource_permissions,
            'resourceold' => $resource_old,
            'inventorychk' => $inventory_permissions,
            'inventoryold' => $inventory_old,
            'test_server' => $this->CI->config->item('test_server'),
            'brand' => $brand,
            'brands' => $brands,
            'usrrole' => $userdat['user_logged_in'],
            'debtpermiss' => $debt_permissions,
            'debttotal' => $debt_total,
        ];
        if (ifset($options,'adaptive',0)==1) {
            $dat['header_view'] = $this->CI->load->view('page/header_adaptive_view', $topmenu_options, TRUE);
        } else {
            $dat['header_view'] = $this->CI->load->view('page/header_view', $topmenu_options, TRUE);
        }
        $leftoptions = [
            'brand' => $brand,
            'activelnk'=>(isset($options['activelnk']) ? $options['activelnk'] : ''),
            'permissions' => $this->CI->menuitems_model->get_user_permissions($options['user_id'], $brand),
        ];
        $dat['left_menu'] = $this->CI->load->view('page/left_menu_view', $leftoptions, TRUE);
        // $dat['popups_view'] = $this->CI->load->view('page/popups_view', [], TRUE);
        return $dat;
    }

    public function _prepare_leadorder_view($res, $user_id, $user_role='manager', $user_payment=0, $edit=0) {
        $this->CI->load->model('shipping_model');
        $this->CI->load->model('orders_model');
        $this->CI->load->model('leadorder_model');
        $this->CI->load->model('user_model');
        $usrdat=$this->CI->user_model->get_user_data($user_id);
        $ord_data=$res['order'];
        $ord_data['out_shipping']=($edit==1 ? $ord_data['shipping'] : ($ord_data['shipping']==0 ? '&mdash;' : MoneyOutput($ord_data['shipping'])));
        $ord_data['out_revenue']=($edit==1 ? $ord_data['revenue'] : ($ord_data['revenue']==0 ? '&mdash;' : MoneyOutput($ord_data['revenue'])));
        $ord_data['out_tax']=($edit==1 ? $ord_data['tax'] : ($ord_data['tax']==0 ? '&mdash;' : MoneyOutput($ord_data['tax'])));
        $ord_data['subtotal']=$this->CI->leadorder_model->oldorder_item_subtotal($ord_data);

        $art_data=$res['artwork'];
        $art_data['item_id']=$ord_data['item_id'];
        $art_data['item_number']=$ord_data['order_itemnumber'];
        $art_data['item_name']=$ord_data['order_items'];
        $art_data['update_message']='';
        $orddata=  array_merge($ord_data, $art_data);
        $weborder=0;
        $payments=$res['payments'];
        if ($ord_data['order_usr_repic']!='' && $ord_data['order_usr_repic']<0) {
            $orddata['replica_view']=$this->CI->load->view('leadorderdetails/website_replica_view', array('edit'=>$edit), TRUE);
            $weborder=1;
        } else {
            $repl_options=array(
                'data'=>$ord_data,
                'edit'=>$edit
            );
            $repl_options['users']=$this->CI->user_model->get_user_leadreplicas();
            $orddata['replica_view']=$this->CI->load->view('leadorder/edit_replica_view', $repl_options, TRUE);
        }
        $orddata['edit']=$edit;
        $orddata['payment_history']=$this->CI->load->view('leadorderdetails/payment_history_view', array('payments'=>$payments), TRUE);
        // Bottom View
        $ticketcnt=$res['numtickets'];
        if ($ticketcnt==0) {
            $ticketview=$this->CI->load->view('leadorderdetails/ticket_dataempty_view', array(),TRUE);
        } else {
            $tickdata=$res['ticket'];
            $ticketview=$this->CI->load->view('leadorderdetails/ticket_data_view', $tickdata, TRUE);
        }
        // Shipping Date
        $shipstatus=$this->CI->leadorder_model->_leadorderview_shipping_status($res);
        $trackcontent = '<div class="trackingdataarea empty">&nbsp</div>';
        $order_items=$res['order_items'];
        $numcolors = 0;
        foreach ($order_items as $order_item) {
            $numcolors+=count($order_item['items']);
        }
        // 1 tracking
        if ($numcolors==1) {
            $orderitem = $order_items[0];
            $itemdata = $orderitem['items'][0];
            if (!empty($itemdata['item_qty'])) {
                if ($orderitem['item_id']>0) {
                    $itemname = $orderitem['item_name'].(empty($itemdata['item_color']) ? '' : ' - '.$itemdata['item_color']);
                } else {
                    $itemname = $itemdata['item_description'];
                }
                $shipoptions = [
                    'shipdate' => $shipstatus['order_status'],
                    'item' => $itemname, // $orderitem['item_name'].(empty($itemdata['item_color']) ? '' : ' - '.$itemdata['item_color']),
                    'qty' => $itemdata['item_qty'],
                    'order_item' => $orderitem['order_item_id'],
                    'item_color' => $itemdata['item_id'],
                ];
                $tracktotal = 0;
                if (!empty($itemdata['trackings'])) {
                    foreach ($itemdata['trackings'] as $tracking) {
                        $tracktotal+=$tracking['qty'];
                    }
                }
                $resttrack = intval($itemdata['item_qty']) - intval($tracktotal);
                $shipoptions['remind'] = $resttrack;
                $shipoptions['completed'] = ($resttrack > 0 ? 0 : 1);
                $shipoptions['shipped'] = intval($tracktotal);
                $trackbody = '';
                if (!empty($itemdata['trackings'])) {
                    $tbodyoptions = [
                        'trackings' => $itemdata['trackings'],
                        'completed' => ($resttrack > 0 ? 0 : 1),
                        'order_item' => $orderitem['order_item_id'],
                        'item_color' => $itemdata['item_id'],
                        'shipped' => $tracktotal,
                    ];
                    if ($edit==1) {
                        $trackbody = $this->CI->load->view('leadorderdetails/tracking_data_edit', $tbodyoptions, TRUE);
                    } else {
                        $trackbody = $this->CI->load->view('leadorderdetails/tracking_data_view', $tbodyoptions, TRUE);
                    }
                }
                $shipoptions['trackbody'] = $trackbody;
                if ($edit==1) {
                    if ($resttrack==0) {
                        $trackcontent = $this->CI->load->view('leadorderdetails/tracking_view', $shipoptions, TRUE);
                    } else {
                        $trackcontent = $this->CI->load->view('leadorderdetails/tracking_edit', $shipoptions, TRUE);
                    }
                } else {
                    $trackcontent = $this->CI->load->view('leadorderdetails/tracking_view', $shipoptions, TRUE);
                }
            }
        } elseif ($numcolors > 1) {
            // Multihip
            $totalitems = 0;
            $tracktotal = 0;
            foreach ($order_items as $order_item) {
                $totalitems+=$order_item['item_qty'];
                $itemcolors = $order_item['items'];
                foreach ($itemcolors as $itemcolor) {
                    foreach ($itemcolor['trackings'] as $tracking) {
                        $tracktotal+=$tracking['qty'];
                    }
                }
            }
            $remains = $totalitems - $tracktotal;
            $allcompleted = 1;
            if ($remains > 0) {
                $allcompleted = 0;
            }
            $trackcontent = '<div class="trackingdataarea">';
            $numhead = 1;
            $trackcontent.='<div class="multitrackbodyarea">';
            foreach ($order_items as $order_item) {
                $itemcolors = $order_item['items'];
                foreach ($itemcolors as $itemcolor) {
                    $trackings = $itemcolor['trackings'];
                    $shipped = 0;
                    foreach ($trackings as $tracking) {
                        $shipped+=$tracking['qty'];
                    }
                    $completed = ($itemcolor['item_qty'] > $shipped ? 0 : 1);
                    if ($order_item['item_id'] > 0) {
                        $itemname = $order_item['item_name'].(empty($itemcolor['item_color']) ? '' : ' - '.$itemcolor['item_color']);
                    } else {
                        $itemname = $itemcolor['item_description'].(empty($itemcolor['item_color']) ? '' : ' - '.$itemcolor['item_color']);
                    }
                    $headoptions = [
                        'item' => $itemname, // $order_item['item_name'].(empty($itemcolor['item_color']) ? '' : ' - '.$itemcolor['item_color']),
                        'qty' => $itemcolor['item_qty'],
                        'order_item' => $order_item['order_item_id'],
                        'item_color' => $itemcolor['item_id'],
                        'headclass' => ($numhead==1 ? '' : 'middlehead'),
                        'completed' => $completed,
                    ];
                    if ($edit==1) {
                        //if ($completed==1) {
                        //    $trackcontent.= $this->CI->load->view('leadorderdetails/multitrack_head_view', $headoptions, TRUE);
                        //} else {
                            $trackcontent.= $this->CI->load->view('leadorderdetails/multitrack_head_edit', $headoptions, TRUE);
                        // }
                    } else {
                        $trackcontent.= $this->CI->load->view('leadorderdetails/multitrack_head_view', $headoptions, TRUE);
                    }
                    $tbodyoptions = [
                        'trackings' => $itemcolor['trackings'],
                        'completed' => $completed,
                        'order_item' => $order_item['order_item_id'],
                        'item_color' => $itemcolor['item_id'],
                        'shipped' => $shipped,
                    ];
                    if ($edit==1) {
                        $trackcontent.=$this->CI->load->view('leadorderdetails/multitrack_data_edit', $tbodyoptions, TRUE);
                    } else {
                        $trackcontent.=$this->CI->load->view('leadorderdetails/multitrack_data_view', $tbodyoptions, TRUE);
                    }
                    $numhead++;
                }
            }
            $trackcontent.='</div>';
            $tfooteroptions = [
                'completed' => $allcompleted,
                'remind' => $remains,
                'shipdate' => $shipstatus['order_status']
            ];
            $trackcontent.=$this->CI->load->view('leadorderdetails/multitrack_footer_view', $tfooteroptions, TRUE);
            $trackcontent.='</div>';
        }
        // Total Due
        $total_due=$res['total_due'];
        $dueoptions = [
            'totaldue'=>$total_due,
        ];
        if ($orddata['brand']=='SR') {
            $dueoptions['checkoutlink']=$this->CI->config->item('srcheckoutlink').$orddata['checkout_link'];
        } else {
            $dueoptions['checkoutlink']=$this->CI->config->item('btcheckoutlink').$orddata['checkout_link'];;
        }

        if ($total_due==0 && $ord_data['payment_total']>0) {
            $dueoptions['class']='closed';
        } else {
            $dueoptions['class']='open';
            if ($total_due<0) {
                $dueoptions['class']='overflow';
            }
        }

        $dueview=$this->CI->load->view('leadorderdetails/totaldue_data_view', $dueoptions, TRUE);
        $bottom_options=array(
            'ticketview'=>$ticketview,
            'shippview'=> $trackcontent,
            'totaldueview'=>$dueview,
            'balance' => $total_due,
        );
        if ($orddata['brand']=='SR') {
            $bottom_options['checkoutlink']=$this->CI->config->item('srcheckoutlink').$orddata['checkout_link'];
        } else {
            $bottom_options['checkoutlink']=$this->CI->config->item('btcheckoutlink').$orddata['checkout_link'];;
        }
        $orddata['taxalign']='';
        if ($edit==0)  {
            if ($ord_data['tax']==0) {
                $orddata['taxalign']='style="text-align: center;"';
            } else {
                $orddata['taxalign']='style="text-align: right;"';
            }
        }
        $profoptions=array(
            'profit_perc'=>$orddata['profit_perc'],
            'profit'=>$orddata['profit'],
            'profit_view'=>'',
            'order_id'=>$ord_data['order_id'],
            'bgcolor' => '#FFFFFF',
            'hitcolor' => '#000000',
            'edit_mode' => $edit,
        );
        if (!empty($orddata['profit_perc'])) {
            $classprof = orderProfitClass($orddata['profit_perc']);
            $profoptions['profit_class'] = $classprof;
            if ($classprof=='green') {
                $profoptions['bgcolor']='#00e947';
            } elseif ($classprof=='red') {
                $profoptions['bgcolor']='#ff0000';
                $profoptions['hitcolor']='#ffffff';
            } elseif ($classprof=='black') {
                $profoptions['bgcolor']='#000000';
                $profoptions['hitcolor']='#ffffff';
            } elseif ($classprof=='orange') {
                $profoptions['bgcolor']='#ea8a0e';
            } elseif ($classprof=='moroon') {
                $profoptions['bgcolor']='#6d0303';
                $profoptions['hitcolor']='#ffffff';
            }
        } else {
            $profoptions['profit_class'] = 'project';
        }
        $profoptions['profit_completed'] = ifset($orddata, 'profit_completed','');
        $profoptions['profit_project'] = ifset($orddata, 'profit_project','');
        if ($usrdat['profit_view']=='Points') {
            $profoptions['profit']=round(floatval($orddata['profit'])*$this->CI->config->item('profitpts'),0).' pts';
            $profoptions['profit_view']='points';
        }
        if (empty($orddata['profit_perc'])) {
            $bottom_options['profit_view']=$this->CI->load->view('leadorderdetails/profitproject_view', $profoptions, TRUE);
        } else {
            if ($profoptions['profit_view']=='points') {
                $bottom_options['profit_view']=$this->CI->load->view('leadorderdetails/profit_points_view', $profoptions, TRUE);
            } else {
                $bottom_options['profit_view']=$this->CI->load->view('leadorderdetails/profit_view', $profoptions, TRUE);
            }
        }

        $data['order_bottom']=$this->CI->load->view('leadorderdetails/order_bottom_view', $bottom_options, TRUE);
        if ($res['order_system_type']=='old') {
            $rushallow=$edit;
            $ord_data['customer_contact']=$art_data['customer_contact'];
            // Switch Template content
            $orddata['template_switch']='&nbsp;';
            if ($edit==0) {
                if ($res['unlocked']==1) {
                    $orddata['template_switch']=$this->CI->load->view('leadorderdetails/order_systemselect_view', array(), TRUE);
                }
                $orddata['item_view']=$this->CI->load->view('leadorderdetails/oldorder_item_view', $orddata, TRUE);
            } else {
                $dboptions=array(
                    'exclude'=>array(-4, -5, -2),
                );
                $orddata['itemslist']=$this->CI->orders_model->get_item_list($dboptions);
                $orddata['item_view']=$this->CI->load->view('leadorderdetails/oldorder_item_edit', $orddata, TRUE);
            }
            $data['order']=$this->CI->load->view('leadorderdetails/order_olddata_view', $orddata, TRUE);
        } else {
            $contacts=$res['contacts'];
            if ($edit==0) {
                $orddata['contacts']=$this->CI->load->view('leadorderdetails/contact_detail_view', array('data'=>$contacts), TRUE);
            } else {
                $orddata['contacts']=$this->CI->load->view('leadorderdetails/contact_detail_edit', array('data'=>$contacts), TRUE);
            }
            // $order_items=$res['order_items'];

            $content='';
            $subtotal=0;
            
            foreach ($order_items as $irow) {
                $imprints=$irow['imprints'];
                if ($orddata['order_blank']==1 && count($imprints)==1) {
                    $imprints[0]['imprint_description']='blank, no imprinting';
                }
                if ($edit==0) {
                    $imprintview=$this->CI->load->view('leadorderdetails/imprint_data_view', array('imprints'=>$imprints), TRUE);
                } else {
                    $ioptions=array(
                        'imprints'=>$imprints,
                        'order_item_id'=>$irow['order_item_id'],
                    );
                    $imprintview=$this->CI->load->view('leadorderdetails/imprint_data_edit', $ioptions, TRUE);
                }
                $showinvent = 0;
                // if ($ord_data['brand']=='SR' && $irow['item_id']>0) {
                if (!empty($irow['inventory_item_id'])) {
                    $showinvent = 1;
                }
                $item_options=array(
                    'order_item_id'=>$irow['order_item_id'],
                    'item_id'=>$irow['item_id'],
                    'items'=>$irow['items'],
                    'imprintview'=>$imprintview,
                    'edit'=>$edit,
                    'showinvent' => $showinvent,
                    'brand' => $ord_data['brand'],
                );
                $subtotal+=($irow['imprint_subtotal']+$irow['item_subtotal']);
                if ($edit==1) {
                    if ($irow['item_id']=='') {
                        $item_options['itemslist'] = $res['itemslist'];
                        $content.=$this->CI->load->view('leadorderdetails/items_data_add', $item_options, TRUE);
                    } else {
                        $content.=$this->CI->load->view('leadorderdetails/items_data_edit', $item_options, TRUE);
                    }
                } else {
                    $content.=$this->CI->load->view('leadorderdetails/items_data_view', $item_options, TRUE);
                }
            }
            $orddata['items']=$content;
            $subtotal+=($ord_data['mischrg_val1']+$ord_data['mischrg_val2']-$ord_data['discount_val']);

            $orddata['subtotal']=($subtotal==0 ? '&nbsp;' : MoneyOutput($subtotal));
            // Shipping
            $shipping=$res['shipping'];

            $shipping_address=$res['shipping_address'];

            $rushallow=$edit;
            $rushlist=ifset($shipping, 'out_rushlist', []);
            $rushoptions=array(
                'edit'=>$edit,
            );

            if (isset($rushlist['rush'])) {
                $rushoptions['rush']=$rushlist['rush'];
                $rushoptions['current']=$shipping['rush_idx'];
                $rushoptions['shipdate']=$shipping['shipdate'];
                if ($edit==1) {
                    // Check terms
                    foreach ($rushlist['rush'] as $rrow) {
                        if ($rrow['date'] == $shipping['shipdate'] && $rrow['rushterm']!='Standard') {
                            $rushallow=0;
                            break;
                        }
                    }
                }
            } else {
                $rushoptions['rush']=array();
                $rushoptions['current']='';
            }

            $rushview=$this->CI->load->view('leadorderdetails/rushlist_view', $rushoptions, TRUE);
            if ($edit==1) {
                $shipdocs_view = $this->CI->load->view('leadorderdetails/shipdocs_edit', ['shipdocs' => $res['shipdocs']], TRUE);
            }
            if (count($shipping_address)==1) {
                $shipcost=$shipping_address[0]['shipping_costs'];
                if ($edit==0) {
                    $cost_view=$this->CI->load->view('leadorderdetails/ship_cost_view', array('shipcost'=>$shipcost),TRUE);
                } else {
                    $costoptions=array(
                        'shipadr'=>$shipping_address[0]['order_shipaddr_id'],
                        'shipcost'=>$shipcost,
                    );
                    $cost_view=$this->CI->load->view('leadorderdetails/ship_cost_edit', $costoptions,TRUE);
                }
                $country_id=$shipping_address[0]['country_id'];
                if ($shipping_address[0]['taxview']==1) {
                    if ($edit==1) {
                        $taxview=$this->CI->load->view('leadorderdetails/tax_data_edit', $shipping_address[0], TRUE);
                    } else {
                        $taxview=$this->CI->load->view('leadorderdetails/tax_data_view', $shipping_address[0], TRUE);
                    }
                } else {
                    $taxview=$this->CI->load->view('leadorderdetails/tax_empty_view', array(), TRUE);
                }
                $cntres = $this->CI->shipping_model->get_country($country_id);
                $states=$this->CI->shipping_model->get_country_states($country_id);
                $shipoptions=array(
                    'shipping'=>$shipping,
                    'countries'=>$res['countries'],
                    'states'=>$states,
                    'shipadr'=>$shipping_address[0],
                    'shipcostview'=>$cost_view,
                    'order'=>$ord_data,
                    'rushview'=>$rushview,
                    'taxview'=>$taxview,
                    'shipcntcode' => ifset($cntres,'country_iso_code_2',''),
                    'shipaddress' => $this->CI->shipping_model->prepare_shipaddress($shipping_address[0]),
                    'shipdocs' => $res['shipdocs'],
                );
                if ($edit==1) {
                    $shipoptions['shipdocs_view']=$shipdocs_view;
                    $orddata['shippingview']=$this->CI->load->view('leadorderdetails/single_ship_edit', $shipoptions, TRUE);
                } else {
                    $orddata['shippingview']=$this->CI->load->view('leadorderdetails/single_ship_view', $shipoptions, TRUE);
                }
            } else {
                $cost_view='';
                $numpp=1;
                foreach ($shipping_address as $srow) {
                    $srow['numpp']=$numpp;
                    $cost_view.=$this->CI->load->view('leadorderdetails/shipping_datarow_view', $srow, TRUE);
                    $numpp++;
                }
                $shipoptions=array(
                    'shipping'=>$shipping,
                    'shipcostview'=>$cost_view,
                    'order'=>$ord_data,
                    'rushview'=>$rushview,
                    'shipdocs' => $res['shipdocs'],
                );
                if ($edit==1) {
                    $shipoptions['shipdocs_view']=$shipdocs_view;
                    $orddata['shippingview']=$this->CI->load->view('leadorderdetails/multi_ship_edit', $shipoptions, TRUE);
                } else {
                    $orddata['shippingview']=$this->CI->load->view('leadorderdetails/multi_ship_view', $shipoptions, TRUE);
                }
            }
            $dateoptions=array(
                'edit'=>$edit,
                'shipping'=>$shipping,
                'user_role' => $user_role,
            );
            if ($edit==1) {
                $orddata['shipdatesview']=$this->CI->load->view('leadorderdetails/shipping_dates_edit', $dateoptions, TRUE);
            } else {
                $orddata['shipdatesview']=$this->CI->load->view('leadorderdetails/shipping_dates_view', $dateoptions, TRUE);
            }

            // Shipping data
            $orddata['shiptax']='&nbsp;';
            $billing=$res['order_billing'];

            $country_id=ifset($billing, 'country_id', '');
            $cntdata = $this->CI->shipping_model->get_country($country_id);
            $states=$this->CI->shipping_model->get_country_states($country_id);
            $billoptions=array(
                'billing'=>$billing,
                'countries'=>$res['countries'],
                'states'=>$states,
                'order'=>$ord_data,
                'financeview'=>$usrdat['finuser'],
                'country_code' => strtolower($cntdata['country_iso_code_2']),
                'billaddress' => $this->CI->shipping_model->prepare_billaddress($billing),
            );
            if ($edit==1) {
                if ($ord_data['order_id']==0) {
                    if ($ord_data['showbilladdress']==1) {
                        $leftcont=$this->CI->load->view('leadorderdetails/billsameadress_edit', $billoptions, TRUE);
                    } else {
                        $leftcont=$this->CI->load->view('leadorderdetails/billadress_edit', $billoptions, TRUE);
                    }
                    $billoptions['leftbilling']=$leftcont;
                    $orddata['billingview']=$this->CI->load->view('leadorderdetails/billing_data_new', $billoptions, TRUE);
                } else {
                    $orddata['billingview']=$this->CI->load->view('leadorderdetails/billing_data_edit', $billoptions, TRUE);
                }
            } else {
                $orddata['billingview']=$this->CI->load->view('leadorderdetails/billing_data_view', $billoptions, TRUE);
            }
            $charges=$res['charges'];
            $editalov=1;
            if ($total_due==0 && $ord_data['payment_total']>0) {
                $editalov=0;
            }
            if ($ord_data['balance_manage']==3) {
                $appoptions=array(
                    'balance_term'=>$ord_data['balance_term'],
                    'credit_appdue'=>$ord_data['credit_appdue'],
                    'appaproved'=>$ord_data['appaproved'],
                    'editalov'=>$editalov,
                );
                if ($edit==1) {
                    $appview=$this->CI->load->view('leadorderdetails/creditapp_edit', $appoptions, TRUE);
                } else {
                    $appview=$this->CI->load->view('leadorderdetails/creditapp_view', $appoptions, TRUE);
                }
            } else {
                $appview='&nbsp;';
            }

            $balancoptions=array(
                'balance_manage'=>$ord_data['balance_manage'],
                'creditapp_view'=>$appview,
                'editalov'=>$editalov,
            );
            if ($edit==1) {
                $balanceview=$this->CI->load->view('leadorderdetails/balance_manage_edit', $balancoptions, TRUE);
            } else {
                $balanceview=$this->CI->load->view('leadorderdetails/balance_manage_view', $balancoptions, TRUE);
            }
            $chargeoptions=array(
                'charges'=>$charges,
                'order'=>$ord_data,
                'balanceview'=>$balanceview,
                'financeview'=>$usrdat['finuser'],
                'payment_user' => $user_payment,
            );

            if ($edit==1) {
                if ($ord_data['order_id']>0) {
                    $orddata['chargeview']=$this->CI->load->view('leadorderdetails/charge_data_edit', $chargeoptions, TRUE);
                } else {
                    $orddata['chargeview']=$this->CI->load->view('leadorderdetails/charge_datafirst_edit', $chargeoptions, TRUE);
                }
            } else {
                $orddata['chargeview']=$this->CI->load->view('leadorderdetails/charge_data_view', $chargeoptions, TRUE);
            }

            // Miscs value
            $discount_options = $ord_data;
            $discount_options['mischrg1_class']=$discount_options['mischrg2_class']='input_border_gray';
            $discount_options['discnt_class']='empty_icon_file';
            $discount_options['discnt_title']='';
            if (abs($ord_data['mischrg_val1'])>0 && empty($ord_data['mischrg_label1'])) {
                $discount_options['mischrg1_class']='input_border_red';
            }
            if (abs($ord_data['mischrg_val2'])>0 && empty($ord_data['mischrg_label2'])) {
                $discount_options['mischrg2_class']='input_border_red';
            }
            if (abs($ord_data['discount_val'])>0 && empty($ord_data['discount_descript'])) {
                $discount_options['discnt_class']='discountdescription_red';
                $discount_options['discnt_title']='All Discounts Must Have Valid Reason Explaining Why';
            } elseif (abs($ord_data['discount_val'])>0 && !empty($ord_data['discount_descript'])) {
                $discount_options['discnt_class']='icon_file';
                $discount_options['discnt_title']=$ord_data['discount_descript'];
            }
            if ($edit==1) {
                $orddata['discounts_view']=$this->CI->load->view('leadorderdetails/discounts_data_edit', $discount_options, TRUE);
            } else {
                $orddata['discounts_view']=$this->CI->load->view('leadorderdetails/discounts_data_view', $discount_options, TRUE);
            }

            $orddata['chargeattemptview']='&nbsp;';
            if ($usrdat['finuser']) {
                $numatempt=$this->CI->leadorder_model->count_charges_attempts($ord_data['order_id']);
                if ($numatempt>0) {
                    $orddata['chargeattemptview']=$this->CI->load->view('leadorderdetails/charge_attempt_view', $ord_data, TRUE);
                }
            }
            $data['order']=$this->CI->load->view('leadorderdetails/order_newdata_view', $orddata, TRUE);
        }
        $message=$res['message'];
        $message['edit']=$edit;
        $data['messages_view']=$this->CI->load->view('leadorderdetails/message_view', $message, TRUE);



        $artdata=$art_data;
        $artdata['rushallow']=$rushallow;
        $locat=$res['artlocations'];
        $locat_view='';
        if ($orddata['order_blank']==1) {
            $blankopt=array(
                'view'=>'block',
            );
        } else {
            $blankopt=array(
                'view'=>'none',
            );
        }
        $locat_view.=$this->CI->load->view('leadorderdetails/artlocs/blank_view', $blankopt, TRUE);
        $artcolors=$artfonts='';
        foreach ($locat as $row) {
            switch ($row['art_type']) {
                case 'Logo':
                    if ($edit==0) {
                        $locat_view.=$this->CI->load->view('leadorderdetails/artlocs/artlocation_logo_view', $row, TRUE);
                    } else {
                        $locat_view.=$this->CI->load->view('leadorderdetails/artlocs/artlocation_logo_edit', $row, TRUE);
                    }
                    break;
                case 'Text':
                    if ($edit==0) {
                        $locat_view.=$this->CI->load->view('leadorderdetails/artlocs/artlocation_text_view', $row, TRUE);
                    } else {
                        $locat_view.=$this->CI->load->view('leadorderdetails/artlocs/artlocation_text_edit', $row, TRUE);
                    }
                    break;
                case 'Repeat':
                    if ($edit==0) {
                        $locat_view.=$this->CI->load->view('leadorderdetails/artlocs/artlocation_repeat_view', $row, TRUE);
                    } else {
                        $locat_view.=$this->CI->load->view('leadorderdetails/artlocs/artlocation_repeat_edit', $row, TRUE);
                    }
                    break;
                case 'Reference':
                    if ($edit==0) {
                        $locat_view.=$this->CI->load->view('leadorderdetails/artlocs/artlocation_reference_view', $row, TRUE);
                    } else {
                        $locat_view.=$this->CI->load->view('leadorderdetails/artlocs/artlocation_reference_edit', $row, TRUE);
                    }
                    break;
            }
            if (!empty($row['art_color1'])) {
                $artcolors.=$row['art_color1'].' ';
            }
            if (!empty($row['art_color2'])) {
                $artcolors.=$row['art_color2'].' ';
            }
            if (!empty($row['font'])) {
                $artfonts.=$row['font'].' ';
            }
        }

        $artdata['locat_view']=$locat_view;
        $proofdocs=$res['proofdocs'];
        $proofview=leadProfdocOut($proofdocs, $edit);
        $numoutprofdoc=ceil(count($proofdocs)/5);
        $artdata['profdocwidth']=$numoutprofdoc*145; // 160;
        $artdata['weborder']=$weborder;
        $artdata['artcolors']=$artcolors;
        $artdata['artfont']=$artfonts;
        $artdata['proofdoc_view']=$proofview;
        $artdata['edit'] = $edit;
        // Clay
        $claydocs=$res['claydocs'];
        $clayview=leadClaydocOut($claydocs, $edit);
        $artdata['claydoc_view']=$clayview;
        $artdata['claycnt'] = count($claydocs);
        $artdata['claydocswidth'] = ceil(count($claydocs)/3)*115;
        // Previews
        $previewdocs=$res['previewdocs'];
        $previewview=leadPreviewdocOut($previewdocs, $edit);
        $artdata['previewdoc_view']=$previewview;
        $artdata['previewcnt'] = count($previewdocs);
        $artdata['previewswidth'] = ceil(count($previewdocs)/3)*115;
        // Templates
        if ($ord_data['brand']=='SR') {
            $artdata['empty_url'] = $this->CI->config->item('sr_empty_template');
            $artdata['empty_title'] = $this->CI->config->item('sr_empty_title');
        } else {
            $artdata['empty_url'] = $this->CI->config->item('sb_empty_template');
            $artdata['empty_title'] = $this->CI->config->item('sb_empty_title');
        }
        $artdata['extendview'] = ifset($res, 'extendview',0);
        // Artwork View
        $data['artview']=$this->CI->load->view('leadorderdetails/artwork_view', $artdata, TRUE);
        return $data;
    }

    public function prepare_duplicateorder($options)
    {
        $dat = array();
        $styles=[];
        if (isset($options['styles'])) {
            $styles=$options['styles'];
        }
        if ($_SERVER['SERVER_NAME']=='lifttest.stressballs.com') {
            $styles[]=array('style'=>'/css/page_view/testsite_view.css');
        }
        $scripts=[];
        if (isset($options['scripts'])) {
            $scripts=$options['scripts'];
        }

        $head_options=[
            'styles'=>$styles,
            'scripts'=>$scripts,
            'gmaps' => ifset($options,'gmaps',0),
        ];
        $dat['head'] = $this->CI->load->view('duplcate_orders/head_view', $head_options, TRUE);
        return $dat;
    }

    public function prepare_mobpagecontent($options=[])
    {
        $dat = [];
        $this->CI->load->model('dashboard_model');
        $this->CI->load->model('menuitems_model');
        $this->CI->load->model('user_model');
        $total_view = '';
        $userchk = $this->CI->user_model->current_user();
        if ($userchk['result']==1) {
            $userdat = $userchk['data'];
            if ($userdat['user_logged_in']=='masteradmin') {
                $total_options = $this->CI->dashboard_model->get_totals('week');
                $total_view = $this->CI->load->view('page_mobile/dashboard_total_view', $total_options, TRUE);
            }
        }
        $brands = $this->CI->menuitems_model->get_userbrands($userdat['id']);
        $styles=[];
        if (isset($options['styles'])) {
            $styles=$options['styles'];
        }
        if ($this->CI->config->item('test_server')) {
            $styles[]=array('style'=>'/css/page_view/testsite_view.css');
        }
        $scripts=[];
        if (isset($options['scripts'])) {
            $scripts=$options['scripts'];
        }
        $brand  = $this->CI->menuitems_model->get_current_brand();
        // Build left menu
        // Mobile menu
        $mobpermissions = $this->CI->menuitems_model->get_user_mobpermissions($options['user_id']);
        // Admin and Alerts
        $admin_permission = 0;
        $adminchk = $this->CI->menuitems_model->get_menuitem('/admin');
        $admin_old = 1;
        if ($adminchk['result']==$this->success_result) {
            $admin_permissionchk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $adminchk['menuitem']['menu_item_id']);
            if ($admin_permissionchk['result']==$this->success_result && $admin_permissionchk['permission']>0) {
                $admin_permission = 1;
                $admin_old = $adminchk['menuitem']['newver'];
            }
        }
        // Reports
        $reports_permissions = 0;
        $reports_old = 1;
        $reportchk = $this->CI->menuitems_model->get_menuitem('/analytics',0, $brand);

        if ($reportchk['result']==$this->success_result) {
            $report_permissionchk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $reportchk['menuitem']['menu_item_id']);
            if ($report_permissionchk['result']==$this->success_result && $report_permissionchk['permission']>0) {
                $reports_permissions = 1;
                $reports_old = $reportchk['menuitem']['newver'];
            }
        }
        // Resources
        $resource_permissions = 0;
        $resource_old = 1;
        $resourcechk = $this->CI->menuitems_model->get_menuitem('/resources',0, $brand);

        if ($resourcechk['result']==$this->success_result) {
            $resource_permissionchk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $resourcechk['menuitem']['menu_item_id']);
            if ($resource_permissionchk['result']==$this->success_result && $resource_permissionchk['permission']>0) {
                $resource_permissions = 1;
                $resource_old = $resourcechk['menuitem']['newver'];
            }
        }

        // Inventory
        $inventory_permissions = 0;
        $inventory_old = 1;
        $inventorychk = $this->CI->menuitems_model->get_menuitem('#printshopinventview',0, $brand);
        if ($inventorychk['result']==$this->success_result) {
            $inventorypermischk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $inventorychk['menuitem']['menu_item_id']);
            if ($inventorypermischk['result']==$this->success_result && $inventorypermischk['permission']>0) {
                $inventory_old = $inventorychk['menuitem']['newver'];
                $inventory_permissions = 1;
            }
        }
        $pagetitle = (isset($options['title']) ? '::'.$options['title'] : '');
        $gmaps = 0;
        if (!empty($this->CI->config->item('google_map_key'))) {
            $gmaps = ifset($options, 'gmaps', 0);
        }

        $head_options=[
            'styles'=>$styles,
            'scripts'=>$scripts,
            'title' => ($this->CI->config->item('system_name').$pagetitle),
            'gmaps' => $gmaps,
            'googlefont' => ifset($options,'googlefont', 0),
        ];
        $head_options['menu'] = $mobpermissions;
        $head_options['activelnk'] = (isset($options['activelnk']) ? $options['activelnk'] : '');
        $dat['head_view'] = $this->CI->load->view('page_mobile/head_view', $head_options, TRUE);
        $topmenu_options = [
            'user_name' => $userdat['first_name'],
            'activelnk' => (isset($options['activelnk']) ? $options['activelnk'] : ''),
            'total_view' => $total_view,
            // 'menu_view' => $menu_view,
            'adminchk' => $admin_permission,
            'adminold' => $admin_old,
            'reportchk' => $reports_permissions,
            'reportsold' => $reports_old,
            'resourcechk' => $resource_permissions,
            'resourceold' => $resource_old,
            'inventorychk' => $inventory_permissions,
            'inventoryold' => $inventory_old,
            'test_server' => $this->CI->config->item('test_server'),
            'brand' => $brand,
            'brands' => $brands,
            'usrrole' => $userdat['user_logged_in'],
            // 'debtpermiss' => $debt_permissions,
            // 'debttotal' => $debt_total,
        ];
        $dat['header_view'] = $this->CI->load->view('page_mobile/header_view', $topmenu_options, TRUE);
        $leftoptions = [
            'brand' => $brand,
            'activelnk'=>(isset($options['activelnk']) ? $options['activelnk'] : ''),
            'permissions' => $this->CI->menuitems_model->get_user_permissions($options['user_id'], $brand),
        ];
        $dat['left_menu'] = $this->CI->load->view('page_mobile/left_menu_view', $leftoptions, TRUE);

        return $dat;
    }

    public function prepare_modern_mobpagecontent($options)
    {
        $dat = [];
        $this->CI->load->model('dashboard_model');
        $this->CI->load->model('menuitems_model');
        $this->CI->load->model('user_model');
        $total_view = '';
        $userchk = $this->CI->user_model->current_user();
        if ($userchk['result']==1) {
            $userdat = $userchk['data'];
            if ($userdat['user_logged_in']=='masteradmin') {
                $total_options = $this->CI->dashboard_model->get_totals('week');
                $total_view = $this->CI->load->view('mobile_modern/dashboard_total_view', $total_options, TRUE);
            }
        }
        $brands = $this->CI->menuitems_model->get_userbrands($userdat['id']);
        $styles=[];
        if (isset($options['styles'])) {
            $styles=$options['styles'];
        }
        if ($this->CI->config->item('test_server')) {
            $styles[]=array('style'=>'/css/page_view/testsite_view.css');
        }
        $scripts=[];
        if (isset($options['scripts'])) {
            $scripts=$options['scripts'];
        }
        $brand  = $this->CI->menuitems_model->get_current_brand();
        // Build left menu
        // Mobile menu
        $mobpermissions = $this->CI->menuitems_model->get_user_mobpermissions($options['user_id']);
        // Admin and Alerts
        $admin_permission = 0;
        $adminchk = $this->CI->menuitems_model->get_menuitem('/admin');
        $admin_old = 1;
        if ($adminchk['result']==$this->success_result) {
            $admin_permissionchk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $adminchk['menuitem']['menu_item_id']);
            if ($admin_permissionchk['result']==$this->success_result && $admin_permissionchk['permission']>0) {
                $admin_permission = 1;
                $admin_old = $adminchk['menuitem']['newver'];
            }
        }
        // Reports
        $reports_permissions = 0;
        $reports_old = 1;
        $reportchk = $this->CI->menuitems_model->get_menuitem('/analytics',0, $brand);

        if ($reportchk['result']==$this->success_result) {
            $report_permissionchk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $reportchk['menuitem']['menu_item_id']);
            if ($report_permissionchk['result']==$this->success_result && $report_permissionchk['permission']>0) {
                $reports_permissions = 1;
                $reports_old = $reportchk['menuitem']['newver'];
            }
        }
        // Resources
        $resource_permissions = 0;
        $resource_old = 1;
        $resourcechk = $this->CI->menuitems_model->get_menuitem('/resources',0, $brand);

        if ($resourcechk['result']==$this->success_result) {
            $resource_permissionchk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $resourcechk['menuitem']['menu_item_id']);
            if ($resource_permissionchk['result']==$this->success_result && $resource_permissionchk['permission']>0) {
                $resource_permissions = 1;
                $resource_old = $resourcechk['menuitem']['newver'];
            }
        }

        // Inventory
        $inventory_permissions = 0;
        $inventory_old = 1;
        $inventorychk = $this->CI->menuitems_model->get_menuitem('#printshopinventview',0, $brand);
        if ($inventorychk['result']==$this->success_result) {
            $inventorypermischk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $inventorychk['menuitem']['menu_item_id']);
            if ($inventorypermischk['result']==$this->success_result && $inventorypermischk['permission']>0) {
                $inventory_old = $inventorychk['menuitem']['newver'];
                $inventory_permissions = 1;
            }
        }
        // Debt
        $debt_permissions = 0;
        $debt_total = 0;
        $debtviewchk = $this->CI->menuitems_model->get_menuitem('#accreceiv',0, $brand);
        if ($debtviewchk['result']==$this->success_result) {
            $debtpermischk = $this->CI->menuitems_model->get_menuitem_userpermisiion($options['user_id'], $debtviewchk['menuitem']['menu_item_id']);
            if ($debtpermischk['result']==$this->success_result && $debtpermischk['permission']>0) {
                $debt_permissions = 1;
                $this->CI->load->model('dashboard_model');
                $debt_total = $this->CI->dashboard_model->get_debt_totals();
            }
        }

        $pagetitle = (isset($options['title']) ? '::'.$options['title'] : '');
        $gmaps = 0;
        if (!empty($this->CI->config->item('google_map_key'))) {
            $gmaps = ifset($options, 'gmaps', 0);
        }

        $head_options=[
            'styles'=>$styles,
            'scripts'=>$scripts,
            'title' => ($this->CI->config->item('system_name').$pagetitle),
            'gmaps' => $gmaps,
            'googlefont' => ifset($options,'googlefont', 0),
        ];
        $head_options['menu'] = $mobpermissions;
        $head_options['activelnk'] = (isset($options['activelnk']) ? $options['activelnk'] : '');
        $dat['head_view'] = $this->CI->load->view('mobile_modern/head_view', $head_options, TRUE);
        $topmenu_options = [
            'user_name' => $userdat['first_name'],
            'activelnk' => (isset($options['activelnk']) ? $options['activelnk'] : ''),
            'total_view' => $total_view,
            'adminchk' => $admin_permission,
            'adminold' => $admin_old,
            'reportchk' => $reports_permissions,
            'reportsold' => $reports_old,
            'resourcechk' => $resource_permissions,
            'resourceold' => $resource_old,
            'inventorychk' => $inventory_permissions,
            'inventoryold' => $inventory_old,
            'test_server' => $this->CI->config->item('test_server'),
            'brand' => $brand,
            'brands' => $brands,
            'usrrole' => $userdat['user_logged_in'],
            'debt_permissions' => $debt_permissions,
            'debt_total' => $debt_total,
        ];
        $dat['header_view'] = $this->CI->load->view('mobile_modern/header_view', $topmenu_options, TRUE);
        $dat['brands_view'] = $this->CI->load->view('mobile_modern/brands_view', $topmenu_options, TRUE);
        $permissions = $this->CI->menuitems_model->get_user_permissions($options['user_id'], $brand);
        $leftoptions = [
            'brand' => $brand,
            'activelnk'=>(isset($options['activelnk']) ? $options['activelnk'] : ''),
            'permissions' => $permissions,
        ];
        $main_menu = $this->CI->load->view('mobile_modern/main_menu_view', $leftoptions, TRUE);
        // Active Link
        $active_label = $active_icon = '';
        if (isset($options['activelnk']) && !empty($options['activelnk'])) {
            foreach ($permissions as $permission) {
                if ($permission['item_link']==$options['activelnk']) {
                    $active_label = $permission['item_name'];
                    $active_icon = $this->_mobile_icon($options['activelnk']);
                    break;
                }
            }

        }
        $suboptions = [
            'main_menu' => $main_menu,
            'activelnk'=>(isset($options['activelnk']) ? $options['activelnk'] : ''),
            'active_label' => $active_label,
            'active_icon' => $active_icon,
        ];
        $dat['subheader_view'] = $this->CI->load->view('mobile_modern/subheader_view', $suboptions, TRUE);
        return $dat;
    }

    private function _mobile_icon($link, $brand='SB') {
        $icon = '';
        if ($link=='/marketing') {
            $icon = '/img/page_view/noun-megaphone-black.svg';
        } elseif ($link=='/leads') {
            $icon = '/img/page_view/noun-filter-black2.svg';
        } elseif ($link == '/orders') {
            $icon = '/img/page_view/noun-tick-black.svg';
        } elseif ($link=='/art') {
            $icon = '/img/page_view/noun-palette-black.svg';
        } elseif ($link=='/fulfillment') {
            $icon = '/img/page_view/noun-delivery-black.svg';
        } elseif ($link=='/accounting') {
            $icon = '/img/page_view/icon-calculate-black2.svg';
        } elseif ($link=='/analytics') {
            $icon = '/img/page_view/chart-line.svg';
        } elseif ($link=='/database') {
            $icon = '/img/page_view/noun-list-black.svg';
        } elseif ($link=='/projects') {
            $icon = '/img/page_view/icon-projects-black.svg';
        }
        return $icon;
    }

    public function build_proofreq_locationsview($artwork_id, $locations, $imprint_locations)
    {
        $content = '';
        $numpp = 1;
        foreach ($locations as $location) {
            if ($location['art_type']=='Logo' || $location['art_type']=='Reference') {
                $content.=$this->CI->load->view('proofrequest/location_logo_view', ['location' =>$location,'numpp' => $numpp, 'imprint_locations' => $imprint_locations], TRUE);
            } elseif ($location['art_type']=='Text') {
                $content.=$this->CI->load->view('proofrequest/location_text_view', ['location' =>$location,'numpp' => $numpp, 'imprint_locations' => $imprint_locations], TRUE);
            } else {
                $content.=$this->CI->load->view('proofrequest/location_repeat_view', ['location' =>$location,'numpp' => $numpp, 'imprint_locations' => $imprint_locations], TRUE);
            }
            $numpp++;
        }
        return $content;
    }

    public function _prepare_newleadorder_view($res, $user_id, $user_role='manager', $user_payment=0, $edit=0)
    {
        $data = [];
        $this->CI->load->model('user_model');
        $this->CI->load->model('shipping_model');
        $this->CI->load->model('leadorder_model');
        // User Data
        $usrdat=$this->CI->user_model->get_user_data($user_id);
        $data['usrdat'] = [
            'user_role' => $user_role,
            'user_id' => $user_id,
            'user_payment' => $user_payment,
        ];
        $data['brand'] = $res['order']['brand'];
        // Messages
        $message = $res['message'];
        $message['edit']=$edit;
        $data['messages_view']=$this->CI->load->view('leadordernew/message_view', $message, TRUE);
        // Contacts
        $contacts = $this->CI->load->view('leadordernew/contact_detail_view', ['contacts'=>$res['contacts'], $edit => $edit], TRUE);
        $data['contacts'] = $contacts;
        $data['order'] = $res['order'];
        // Prepare shipping view
        if (count($res['shipping_address'])<2) {
            // 1 shipping address
            // if ($edit==0) {
                // View
            $shipaddres = $res['shipping_address'][0];
            $country_id = $shipaddres['country_id'];
            // States
            $states=$this->CI->shipping_model->get_country_states($country_id);
            $shipdocview = $this->CI->load->view('leadordernew/shipdocs_data_view', ['shipdocs' => $res['shipdocs'], 'edit' => $edit], TRUE);
            $taxoptions = [
                'address' => $shipaddres,
                'edit' => $edit,
            ];
            $taxview = $this->CI->load->view('leadordernew/tax_data_view', $taxoptions, TRUE);
            $rushlist = [];
            if (isset($res['shipping']['out_rushlist']['rush'])) {
                $rushlist = $res['shipping']['out_rushlist']['rush'];
            }
            $shipoptions = [
                'address' => $shipaddres,
                'shipaddress' => $this->CI->shipping_model->prepare_shipaddress($shipaddres),
                'countries' => $res['countries'],
                'states' => $states,
                'shipping' => $res['shipping'],
                'shipdocs' => $shipdocview,
                'order' => $res['order'],
                'edit' => $edit,
                'taxview' => $taxview,
                'rushlists' => $rushlist,
                'rush_idx' => $res['shipping']['rush_idx'],
            ];
            $shiptaxview = $this->CI->load->view('leadordernew/shipaddres_single_view', $shipoptions, TRUE);
        } else {
            // Multiship
            $shipoptions = [
                'addresses' => $res['shipping_address'],
                'shipping' => $res['shipping'],
                'shipdocs' => $res['shipdocs'],
                'order' => $res['order'],
                'edit' => $edit,
            ];
            $shiptaxview = $this->CI->load->view('leadordernew/shipaddres_multiple_view', $shipoptions, TRUE);;
        }
        $data['shiptaxview'] = $shiptaxview;
        $data['shipping'] = $res['shipping'];
        // Items & colors
        $items = $res['order_items'];
        if ($edit==0) {
            $data['itemsview'] = $this->CI->load->view('leadordernew/items_data_view', ['items' => $items], TRUE);
        } else {
            $data['itemsview'] = $this->CI->load->view('leadordernew/items_data_edit', ['items' => $items, 'itemslist' => $res['itemslist']], TRUE);
        }
        // Art section
        if ($res['order']['brand']=='SR') {
            $data['empty_url'] = $this->CI->config->item('sr_empty_template');
            $data['empty_title'] = $this->CI->config->item('sr_empty_title');
        } else {
            $data['empty_url'] = $this->CI->config->item('sb_empty_template');
            $data['empty_title'] = $this->CI->config->item('sb_empty_title');
        }
        // Art locations
        $data['artlocatview'] = $this->CI->load->view('leadordernew/artlocations_view', ['artlocations' => $res['artlocations'], 'edit' => $edit], TRUE);
        $res['artwork']['weborder'] = $res['order']['weborder'];
        $artcolors = $artfonts = '';
        if ($res['order']['weborder']) {
            foreach ($res['artlocations'] as $location) {
                if (!empty($location['art_color1'])) {
                    $artcolors.=($location['art_color1']=='Choose for me' ? '' : $location['art_color1'].' ');
                }
                if (!empty($location['art_color2'])) {
                    $artcolors.=($location['art_color2']=='Choose for me' ? '' : $location['art_color2'].' ');
                    // $artcolors.=$location['art_color2'].' ';
                }
                if (!empty($location['font'])) {
                    $artfonts.=$location['font'].' ';
                }
            }
        }
        $res['artwork']['artcolors'] = $artcolors;
        $res['artwork']['artfonts'] = $artfonts;
        $data['artwork'] = $res['artwork'];
        // Billing, Payments, CC
        $billing = $res['order_billing'];
        $country_id = $billing['country_id'];
        $states=$this->CI->shipping_model->get_country_states($country_id);
        $checkoutlink = ($res['order']['brand']=='SR' ? $this->CI->config->item('srcheckoutlink') : $this->CI->config->item('btcheckoutlink')).$res['order']['checkout_link'];

        $payoptions = [
            'billing' => $billing,
            'countries' => $res['countries'],
            'states' => $states,
            'charges' => $res['charges'],
            'payments' => $res['payments'],
            'order' => $res['order'],
            'edit' => $edit,
            'billingaddress' => $this->CI->shipping_model->prepare_billaddress($billing),
            'checkoutlink' => $checkoutlink,
//            'finuser' => $user['finuser'],
            'payment_user' => $user_payment,
            'billsame' => 0,
        ];
        if ($edit==1 && $res['order']['order_id']<=0 && $res['order']['brand']!='SR') {
            $payoptions['billsame'] = 1;
        }
        $data['paymentsview'] = $this->CI->load->view('leadordernew/payment_view', $payoptions, TRUE);
        // Fullfilment
        $profoptions = [
            'profit' => $res['order']['profit'],
            'profit_class' => $res['order']['profit_class'],
            'profit_view' => 'money',
            'profit_perc' => $res['order']['profit_perc'],
        ];
        if ($usrdat['profit_view']=='Points') {
            $profoptions['profit']=round(floatval($res['order']['profit'])*$this->CI->config->item('profitpts'),0).' pts';
            $profoptions['profit_view']='points';
        }
        if (empty($res['order']['order_cog'])) {
            $profoptions['profit_perc'] = $this->CI->config->item('default_profit');// $res['order']['profit_project'];
            $data['profitview'] = $this->CI->load->view('leadordernew/profit_project_view', $profoptions, TRUE);
        } else {
            $data['profitview'] = $this->CI->load->view('leadordernew/profit_view', $profoptions, TRUE);
        }
        $artwork = $res['artwork']['artwork_id'];
        // Clay Models && Preview
        $clayoptions = [
            'artwork' => $artwork,
            'edit' => $edit,
            'clayhistory' => $res['claydocs']['historical'],
            'previewhistory' => $res['previewdocs']['historical'],
        ];
        if ($res['claydocs']['historical']==0) {
            $clayoptions['claydocs'] = $res['claydocs']['options'];
        } else {
            $clayoptions['claydocs'] = $res['claydocs']['clays'];
        }
        if ($res['previewdocs']['historical']==0) {
            $clayoptions['previews'] = $res['previewdocs']['options'];
        } else {
            $clayoptions['previews'] = $res['previewdocs']['previews'];
        }
        $data['clayprevview'] = $this->CI->load->view('leadordernew/claypreview_tabs_view', $clayoptions, TRUE);
        // Trackings
        $shipstatus=$this->CI->leadorder_model->_leadorderview_shipping_status($res);
        $data['trackingview'] = $this->_prepare_tracking_content($res['order_items'], $shipstatus, $edit);
        // Proofs
        $proofoptions = [
            'artwork' => $artwork,
            'edit' => $edit
        ];
        if ($res['proofdocs']['historical']==1) {
            $proofoptions['proofs'] = $res['proofdocs']['proofs'];
            $proofdocs_view  = $this->CI->load->view('leadordernew/proofdocs_historical_view', $proofoptions, TRUE);
        } else {
            $proofoptions['proofs'] = $res['proofdocs'];
            $proofdocs_view  = $this->CI->load->view('leadordernew/proofdocs_list_view',  $proofoptions, TRUE);
        }
        $data['proofsview'] = $this->CI->load->view('leadordernew/proofs_view', ['prooflist' => $proofdocs_view, 'proofs' => $res['proofdocs'],  'artwork' => $artwork, 'edit' => $edit], TRUE);
        $nethistory = '&nbsp;';
        if (count($res['nethistory']) > 0) {
            $nethistory = $this->CI->load->view('leadordernew/fullfilm_history_view', ['orders' => $res['nethistory']], TRUE);
        }
        $data['fullfilm_history'] = $nethistory;
        return $data;
    }

    public function _prepare_tracking_content($order_items, $shipstatus, $edit)
    {
        // $trackcontent = '<div class="fulflm_shipping empty">&nbsp</div>';
        $trackcontent = '&nbsp;';
        $numcolors = 0;
        foreach ($order_items as $order_item) {
            $numcolors+=count($order_item['items']);
        }
        $services = [];
        $services[] = ['key' => 'UPS', 'value' => 'UPS'];
        $services[] = ['key' => 'FedEx', 'value' => 'FedEx'];
        $services[] = ['key' => 'DHL', 'value' => 'DHL'];
        $services[] = ['key' => 'USPS', 'value' => 'USPS'];
        $services[] = ['key' => 'Van', 'value' => 'Van'];
        $services[] = ['key' => 'Pickup', 'value' => 'Pickup'];
        $services[] = ['key' => 'Courier', 'value' => 'Courier'];
        $services[] = ['key' => 'Other', 'value' => 'Other'];
        if ($numcolors==1) {
            $orderitem = $order_items[0];
            $itemdata = $orderitem['items'][0];
            if (!empty($itemdata['item_qty'])) {
                if ($orderitem['item_id'] > 0) {
                    $itemname = $orderitem['item_name'] . (empty($itemdata['item_color']) ? '' : ' - ' . $itemdata['item_color']);
                } else {
                    $itemname = $itemdata['item_description'];
                }
                $shipoptions = [
                    'shipdate' => $shipstatus['order_status'],
                    'item' => $itemname, // $orderitem['item_name'].(empty($itemdata['item_color']) ? '' : ' - '.$itemdata['item_color']),
                    'qty' => $itemdata['item_qty'],
                    'order_item' => $orderitem['order_item_id'],
                    'item_color' => $itemdata['item_id'],
                ];
                $tracktotal = 0;
                if (!empty($itemdata['trackings'])) {
                    foreach ($itemdata['trackings'] as $tracking) {
                        $tracktotal += $tracking['qty'];
                    }
                }
                $resttrack = intval($itemdata['item_qty']) - intval($tracktotal);
                $shipoptions['remind'] = $resttrack;
                $shipoptions['completed'] = ($resttrack > 0 ? 0 : 1);
                $shipoptions['shipped'] = intval($tracktotal);
                $shipoptions['edit'] = $edit;
                $trackbody = '';
                if (!empty($itemdata['trackings'])) {
                    $tbodyoptions = [
                        'trackings' => $itemdata['trackings'],
                        'completed' => ($resttrack > 0 ? 0 : 1),
                        'order_item' => $orderitem['order_item_id'],
                        'item_color' => $itemdata['item_id'],
                        'shipped' => $tracktotal,
                        'services' => $services,
                        'edit' => $edit,
                    ];
                    $trackbody = $this->CI->load->view('leadordernew/tracking_data_view', $tbodyoptions, TRUE);
                }
                $shipoptions['trackbody'] = $trackbody;
                $trackcontent = $this->CI->load->view('leadordernew/tracking_view', $shipoptions, TRUE);
            }
        } elseif ($numcolors > 1) {
            // Multi Items Track
            $totalitems = 0;
            $tracktotal = 0;
            foreach ($order_items as $order_item) {
                $totalitems+=$order_item['item_qty'];
                $itemcolors = $order_item['items'];
                foreach ($itemcolors as $itemcolor) {
                    foreach ($itemcolor['trackings'] as $tracking) {
                        $tracktotal+=$tracking['qty'];
                    }
                }
            }
            $remains = $totalitems - $tracktotal;
            $allcompleted = 1;
            if ($remains > 0) {
                $allcompleted = 0;
            }
            $footeroptions = [
                'completed' => $allcompleted,
                'remind' => $remains,
                'shipdate' => $shipstatus['order_status'],
            ];
            $trackcontent = '';
            $numpp = 0;
            foreach ($order_items as $order_item) {
                $items = $order_item['items'];
                foreach ($items as $item) {
                    if (!empty($item['item_qty'])) {
                        if ($order_item['item_id'] > 0) {
                            $itemname = $order_item['item_name'] . (empty($item['item_color']) ? '' : ' - ' . $item['item_color']);
                        } else {
                            $itemname = $item['item_description'];
                        }
                        $shipoptions = [
                            'shipdate' => $shipstatus['order_status'],
                            'item' => $itemname, // $orderitem['item_name'].(empty($itemdata['item_color']) ? '' : ' - '.$itemdata['item_color']),
                            'qty' => $item['item_qty'],
                            'order_item' => $order_item['order_item_id'],
                            'item_color' => $item['item_id'],
                        ];
                        $tracktotal = 0;
                        if (!empty($item['trackings'])) {
                            foreach ($item['trackings'] as $tracking) {
                                $tracktotal += $tracking['qty'];
                            }
                        }
                        $resttrack = intval($item['item_qty']) - intval($tracktotal);
                        $shipoptions['remind'] = $resttrack;
                        $shipoptions['completed'] = ($resttrack > 0 ? 0 : 1);
                        $shipoptions['shipped'] = intval($tracktotal);
                        $shipoptions['edit'] = $edit;
                        $trackbody = '';
                        if (!empty($item['trackings'])) {
                            $tbodyoptions = [
                                'trackings' => $item['trackings'],
                                'completed' => ($resttrack > 0 ? 0 : 1),
                                'order_item' => $order_item['order_item_id'],
                                'item_color' => $item['item_id'],
                                'shipped' => $tracktotal,
                                'services' => $services,
                                'edit' => $edit,
                            ];
                            $trackbody = $this->CI->load->view('leadordernew/tracking_data_view', $tbodyoptions, TRUE);
                        }
                        $shipoptions['trackbody'] = $trackbody;
                        if ($numpp > 0) {
                            $trackcontent.='<div class="fulflmshipping_track_separator">&nbsp;</div>';
                        }
                        $trackcontent.=$this->CI->load->view('leadordernew/multitracking_view', $shipoptions, TRUE);
                        $numpp++;
                    }
                }
            }
            // Add total footer
            $trackcontent.=$this->CI->load->view('leadordernew/multitracking_footer_view', $footeroptions, TRUE);
        }
        return $trackcontent;
    }

    public function build_shippadress_view($addresses, $shipping, $order_qty, $countries, $edit)
    {
        $this->CI->load->model('shipping_model');
        $numpp=1;
        $shipaddrview='';
        foreach ($addresses as $address) {
            $cntdat = $this->CI->shipping_model->get_country($address['country_id']);
            $states=$this->CI->shipping_model->get_country_states($address['country_id']);
            $shipoptions = [
                'shipping'=>$shipping,
                'countries'=>$countries,
                'states'=>$states,
                'address'=>$address,
                // 'shipcostview'=>$cost_view,
                // 'taxview'=>$taxview,
                'numpp'=>$numpp,
                'total_itemqty'=>$order_qty,
                'shipcntcode' => $cntdat['country_iso_code_2'],
                'edit'=>$edit,
                'shipaddress' => $this->CI->shipping_model->prepare_shipaddress($address)
            ];
            $shipaddrview.=$this->CI->load->view('leadordernew/multiship_address_view', $shipoptions, TRUE);
            $numpp++;
        }
        if ($edit==1) {
            $shipaddrview.=$this->CI->load->view('leadordernew/multiship_address_add',[], TRUE);
        }
        return $shipaddrview;
    }

    public function build_shiptotals_view($shipping_address, $order_qty)
    {
        $totalqty = $totalship = $totaltax = 0;
        foreach ($shipping_address as $srow) {
            $totalqty+=$srow['item_qty'];
            $totalship+=$srow['shipping'];
            $totaltax+=$srow['sales_tax'];
        }
        $totalclass='';
        if ($totalqty!=$order_qty) {
            $totalclass='error';
        }
        $options=array(
            'order_qty'=>$order_qty,
            'totalclass'=>$totalclass,
            'totalqty'=>$totalqty,
            'totalship'=>(empty($totalship) ? '&nbsp;' : MoneyOutput($totalship)),
            'totaltax'=>(empty($totaltax) ? '&nbsp;' : MoneyOutput($totaltax)),
        );
        $total_view=$this->CI->load->view('leadordernew/multishipping_total_view',$options, TRUE);
        return $total_view;

    }
}