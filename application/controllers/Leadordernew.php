<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Leadordernew extends MY_Controller
{
    private $restore_orderdata_error='Edit Connection Lost. Please, recall form';
    private $locktimeout='You have been timed out from this page due to inactivity';
    private $profitproject='proj';
    protected $TRACK_TEMPLATE='track_message';

    protected $NO_ART_REMINDER='Need Art Reminder';
    protected $ART_PROOF='Art Proof';
    protected $NEED_APPROVE_REMINDER='Need Approval Reminder';
    protected $adminrole = 'masteradmin';
    private $emptycontent = '&nbsp;';


    public function __construct()
    {
        parent::__construct();
        $this->load->model('leadorder_model');
        $this->load->model('engaded_model');
    }

    public function index() {}

    public function leadorder_change_new()
    {
        if ($this->isAjax()) {
            $postdata=$this->input->post();
            $order=(isset($postdata['order']) ? $postdata['order'] : 0);
            $brand = ifset($postdata,'brand','ALL');
            $callpage = ifset($postdata, 'page', 'art_tasks');
            $edit = ifset($postdata, 'edit', 1);
            $ordersession = ifset($postdata, 'ordersession', '');
            // Remove from session
            if (!empty($ordersession)) {
                usersession($ordersession,NULL);
            }
            $locrecid = ifset($postdata,'locrecid', 0);
            if ($locrecid > 0) {
                $this->engaded_model->clean_engade($locrecid);
            }
            $mdata = [];
            if ($order==0) {
                // New Order
                $res=$this->leadorder_model->add_newlead_order($this->USR_ID, $brand);
                $edit=1;
            } else {
                // Get Order Data
                $res=$this->leadorder_model->get_leadorder($order, $this->USR_ID, $brand);
                if ($res['result']==$this->success_result) {
                    $brand = $res['order']['brand'];
                }
                $edit = ifset($postdata, 'edit', 0);
            }
            $error=$res['msg'];
            if ($res['result']==$this->success_result) {
                $error = '';
                // Add items list
                $this->load->model('orders_model');
                $dboptions=array(
                    'exclude'=>array(-4, -5, -2),
                    'brand' => ($brand=='SR') ? 'SR' : 'BT',
                );
                $res['itemslist']=$this->orders_model->get_item_list($dboptions);
                // Temporary
                $artwork_id = $res['artwork']['artwork_id'];
                // Get new proofs
                $this->load->model('artwork_model');
                $proofdat = $this->artwork_model->get_artwork_proofnew($artwork_id);
                $res['proofdocs'] = $proofdat;
                $this->load->model('artlead_model');
                // Previews
                $prevdat = $this->artlead_model->get_previewsnew($artwork_id);
                $res['previewdocs'] = $prevdat;
                // Clay models
                $claydat = $this->artlead_model->get_claymodelsnew($artwork_id);
                $res['claydocs'] = $claydat;
                // End Temporary
                // $mdata['cancelorder'] = 0;
                $mdata['cancelorder'] = $res['order']['is_canceled'];
                $leadsession='leadorder'.uniq_link(15);
                // Generate new session
                $options = [];
                $options['current_page'] = $callpage;
                $options['leadsession'] = $leadsession;
                $options['mapuse'] = empty($this->config->item('google_map_key')) ? 0 : 1;
                $orddata=$res['order'];
                if ($order==0) {
                    // Prepare New Order view
                    $head_options = [
                        // 'order_head' => $this->load->view('leadorderdetails/head_order_view', $orddata,TRUE),
                        'callpage' => $callpage,
                        'leadsession' => $leadsession,
                        'prvorder' => 0,
                        'nxtorder' => 0,
                        'copyorder' => 0,
                        'order_id' => $orddata['order_id'],
                        'brand' => $brand,
                        'customer' => $orddata['customer_name'],
                        'order_num' => $orddata['order_num'],
                        'order_date' => $orddata['order_date'],
                        'order_confirm' => $orddata['order_confirmation'],
                        'edit' => $edit,
                        'mapuse' => empty($this->config->item('google_map_key')) ? 0 : 1,
                    ];
                    $head_options['unlocked']=0;
                    $header = $this->load->view('leadordernew/header_view', $head_options, true);
                    // $mdata['cancelorder'] = $orddata['is_canceled'];
                    // $data=$this->template->_prepare_newleadorder_view($res, $this->USR_ID, $this->USR_ROLE, $this->USER_PAYMENT, $edit);
                    $locking='';
                } else {
                    $head_options = [
                        // 'order_head' => $this->load->view('leadorderdetails/head_order_view', $orddata,TRUE),
                        'callpage' => $callpage,
                        'leadsession' => $leadsession,
                        'prvorder' => $res['prvorder'],
                        'nxtorder' => $res['nxtorder'],
                        'order_id' => $orddata['order_id'],
                        'brand' => $brand,
                        'customer' => $orddata['customer_name'],
                        'order_num' => $orddata['order_num'],
                        'order_date' => $orddata['order_date'],
                        'order_confirm' => $orddata['order_confirmation'],
                        'edit' => $edit,
                        'copyorder' => $brand=='SR' ? 1 : 0,
                    ];
                    $engade_res=$this->engaded_model->check_engade(array('entity'=>'ts_orders','entity_id'=>$order));
                    $res['unlocked']=$engade_res['result'];
                    if ($edit==0) {
                        // View order
                        // Get Data about Engaded records
                        // Build Head
                        $head_options['unlocked']=$engade_res['result'];
                        if ($engade_res['result']==$this->error_result) {
                            $voptions=array(
                                'user'=>$engade_res['lockusr'],
                            );
                            // $options['editbtnview']=$this->load->view('leadorderdetails/orderlocked_view', $voptions, TRUE);
                            // $head_options['editbtnview']=$this->load->view('leadorderdetails/orderlocked_view', $voptions, TRUE);
                        } elseif ($orddata['is_canceled']==1) {
                            $head_options['unlocked']=$this->error_result;
                            // $head_options['editbtnview']=$this->load->view('leadorderdetails/ordercanceled_view', array(), TRUE);
                        }
                        $head_options['timeout'] = 0;
                        $locking='';
                    } else {
                        $head_options['prvorder'] = $head_options['nxtorder'] = 0;
                        $head_options['copyorder'] = 0;
                        $lockoptions=array(
                            'entity'=>'ts_orders',
                            'entity_id'=>$order,
                            'user_id'=>$this->USR_ID,
                        );
                        $chklock=$this->engaded_model->check_engade($lockoptions);
                        if ($chklock==$this->error_result) {
                            $error='Order was locked for edit by other user. Try later';
                            $this->ajaxResponse($mdata, $error);
                        }
                        $locking=$this->engaded_model->lockentityrec($lockoptions);
                        // $res['locrecid']=$locking;
                        $head_options['unlocked']=$engade_res['result'];
                        if ($this->input->ip_address()=='127.0.0.1') {
                            $head_options['timeout']=(time()+$this->config->item('loctimeout_local'))*1000;
                        } else {
                            $head_options['timeout']=(time()+$this->config->item('loctimeout'))*1000;
                        }

                    }
                    $head_options['mapuse'] = empty($this->config->item('google_map_key')) ? 0 : 1;
                    $header = $this->load->view('leadordernew/header_view', $head_options, true);
                    $mdata['cancelorder'] = $orddata['is_canceled'];
                }
                $data=$this->template->_prepare_newleadorder_view($res, $this->USR_ID, $this->USR_ROLE, $this->USER_PAYMENT,$edit);
                $data['header'] = $header;

                $content = $this->load->view('leadordernew/page_view', $data, true);
                $mdata['content'] = $content;
                // $mdata['header'] = $header;
                if ($res['order_system_type']=='old') {
                    $leadorder=array(
                        'order'=>$orddata,
                        'payments'=>$res['payments'],
                        'artwork'=>$res['artwork'],
                        'artlocations'=>$res['artlocations'],
                        'artproofs'=>$res['proofdocs'],
                        'message'=>$res['message'],
                        'order_system'=>$res['order_system_type'],
                        'locrecid'=>$locking,
                    );
                } else {
                    $leadorder=array(
                        'order'=>$orddata,
                        'payments'=>$res['payments'],
                        'artwork'=>$res['artwork'],
                        'artlocations'=>$res['artlocations'],
                        'artproofs'=>$res['proofdocs'],
                        'message'=>$res['message'],
                        'contacts'=>$res['contacts'],
                        'order_items'=>$res['order_items'],
                        'order_system'=>$res['order_system_type'],
                        'shipping'=>$res['shipping'],
                        'shipping_address'=>$res['shipping_address'],
                        'billing'=>$res['order_billing'],
                        'charges'=>$res['charges'],
                        'claydocs' => $res['claydocs'],
                        'previewdocs' => $res['previewdocs'],
                        'shipdocs' => $res['shipdocs'],
                        'delrecords'=>[],
                        'locrecid'=>$locking,
                    );
                }
                usersession($leadsession, $leadorder);
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Prepare Send invoice form
    public function leadorderinv_prepare() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                $res=$this->leadorder_model->prepare_orderinvemail($leadorder, $this->USR_ID);
                if ($res['result']==$this->error_result) {
                    $error=$res['msg'];
                } else {
                    // $sender = $this->config->item('customer_notification_sender');
                    $data=$res['data'];
                    $sender = $data['sender'];
                    $options = array(
                        'order_id' => $data['order_id'],
                        'from' => $sender,
                        'tomail' => $data['contact_mail'],
                        'subject' => $data['subject'],
                        'message' => $data['message'],
                    );
                    $mdata['content'] = $this->load->view('leadordernew/invoice_sendemail_view', $options, TRUE);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Send Invoice
    public function sendinvoice() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // $data = $this->input->post();
                $res = $this->leadorder_model->send_invoicemail($postdata, $leadorder, $this->USR_ID, $ordersession);
                if ($res['result'] == $this->error_result) {
                    $error = $res['msg'];
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Prepare invoice PDF
    public function prepare_invoice() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                $res=$this->leadorder_model->prepare_invoicedoc($leadorder, $this->USR_ID);
                if ($res['result']==$this->error_result) {
                    $error=$res['msg'];
                } else {
                    $mdata['docurl']=$res['html_path'];
                    $mdata['balance_term'] = $leadorder['order']['balance_term'];
                    $mdata['balance_due'] = $leadorder['order']['credit_appdue'];
                }
                $mdata['content'] = $res;
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // View Art Location source / ready image
    public function artlocation_view() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }

                $artwork_art_id=$this->input->post('artloc');
                $doctype=$this->input->post('doctype');
                $this->load->model('artlead_model');
                $res = $this->artlead_model->show_artlocation($leadorder, $artwork_art_id, $ordersession);
                if ($res['result'] == $this->error_result) {
                    $error = $res['msg'];
                } else {
                    $location=$res['location'];
                    if ($location['art_type']=='Repeat') {
                        $mdata['arttype']='repeat';
                        $locs=$this->artlead_model->show_artdata($location,$doctype);
                        if ($locs['result']==$this->error_result) {
                            $error=$locs['msg'];
                        } else {
                            $mdata['viewurls']=$locs['urls'];
                        }
                    } else {
                        $mdata['arttype']='logo';
                        if ($doctype=='source') {
                            $artlocurl=str_replace('//','/',$location['logo_src']);
                        } else {
                            $artlocurl=str_replace('//','/',$location['logo_vectorized']);
                        }
                        if (substr($artlocurl,0,1)!=='/') {
                            $artlocurl='/'.$artlocurl;
                        }
                        $mdata['artlocurl'] = $artlocurl;
                    }
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function art_showtemplates() {
        if ($this->isAjax()) {
            $mdata=array();
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);

            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                $res=$this->leadorder_model->get_templates($leadorder);

                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $templates=$res['templates'];
                    $mdata['custom']=$res['custom'];
                    if ($res['custom']==1) {
                        $templates=$res['templates'];
                        $templ_options=array();
                        if (count($templates)==0) {
                            $error='Empty list of Templates';
                        } else {
                            $templ_options['templates_list']=$this->load->view('artpage/templates_list_view',array('templates'=>$templates),TRUE);
                            $mdata['content']=$this->load->view('artpage/item_templates_view',$templ_options,TRUE);
                        }
                    } else {
                        if (count($templates)==0) {
                            $error='Empty list of Templates';
                        } else {
                            $mdata['templates']=$templates;
                        }

                    }
                }
                $this->ajaxResponse($mdata, $error);

            }
        }
    }

    // Prepare message for online checkout
    public function prepare_checkout_invite()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $error = $this->restore_orderdata_error;
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (!empty($leadorder)) {
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $res=$this->leadorder_model->prepare_checkout_invite($leadorder, $this->USR_ID, $ordersession);
                $error = $res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $order = $res['order'];
                    if ($order['brand']=='SR') {
                        $finemail = $this->config->item('fin_srdept_email');
                    } else {
                        $finemail = $this->config->item('fin_sbdept_email');
                    }
                    $options = [
                        'order' => $order['order_num'],
                        'order_id' => $order['order_id'],
                        'invite_name' => $res['invite_name'],
                        'invite_email' => $res['invite_email'],
                        'from' => $finemail,
                        'subject' => $res['subject'],
                    ];
                    if ($res['count_contacts'] > 1) {
                        $options['cc_name'] = $res['cc_name'];
                        $options['cc_email'] = $res['cc_email'];
                    }
                    if ($res['count_contacts'] > 2) {
                        $options['bcc_name'] = $res['bcc_name'];
                        $options['bcc_email'] = $res['bcc_email'];
                    }
                    $mdata['content'] = $this->load->view('leadordernew/invite_checkout_view', $options, true);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Change contact
    public function change_contact() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }

                if (!isset($postdata['fldname']) || !isset($postdata['contact']) || !isset($postdata['newval'])) {
                    $error='Post Data Not Full';
                    $this->ajaxResponse($mdata, $error);
                }
                $contact_id=$postdata['contact'];
                $fldname=$postdata['fldname'];
                $newval=$postdata['newval'];
                $res=$this->leadorder_model->edit_contact($leadorder, $contact_id, $fldname, $newval, $ordersession);
                if ($res['result']==$this->error_result) {
                    $error=$res['msg'];
                } else {
                    if ($fldname=='contact_emal') {
                        if (empty($newval) || !valid_email_address($newval)) {
                            $mdata['locstatus']=1;
                        } else {
                            $mdata['locstatus']=0;
                        }
                    }
                    $leadorder=usersession($ordersession);
                    $contacts=$leadorder['contacts'];
                    $phone='';
                    foreach ($contacts as $row) {
                        if ($row['order_contact_id']==$contact_id) {
                            $phone=$row['contact_phone'];
                        }
                    }
                    $mdata['contact_phone']=$phone;
                    $mdata['freshship'] = $mdata['freshbill'] = 0;
                    if (isset($res['shipcontact'])) {
                        $mdata['freshship'] = 1;
                        $mdata['shipcontact'] = $res['shipcontact'];
                    }
                    if (isset($res['billcontact'])) {
                        $mdata['freshbill'] = 1;
                        $mdata['billcontact'] = $res['billcontact'];
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Change common data - not need recalc, etc
    public function change_order_commondata()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $postdata=$this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 0);

            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                if (!isset($postdata['entity']) || !isset($postdata['fldname']) || !isset($postdata['newval'])) {
                    $error='Changes parameter is not full';
                } else {
                    $entity=$postdata['entity'];
                    $fldname=$postdata['fldname'];
                    $newval=$postdata['newval'];

                    if ($entity=='order' && $fldname=='shipdate' && $newval!='') {
                        $newval=strtotime($newval);
                    } elseif ($entity=='shipping' && $fldname=='event_date' && $newval!='') {
                        $newval=strtotime($newval);
                    } elseif ($entity=='order' && $fldname=='credit_appdue' && $newval!='') {
                        $newval=strtotime($newval);
                    } elseif ($entity=='order' && $fldname=='order_date') {
                        if ($newval!='') {
                            $newval=strtotime($newval);
                        } else {
                            $error='Select Order Date';
                            $this->ajaxResponse($mdata, $error);
                        }
                    }
                    $res=$this->leadorder_model->change_order_input($leadorder, $entity, $fldname, $newval, $ordersession);
                    $error=$res['msg'];
                    if (isset($res['old_value'])) {
                        $mdata['old_value']=$res['old_value'];
                    }
                    if ($res['result']==$this->success_result) {
                        $error='';
                        $mdata['freshship'] = $mdata['freshbill'] = 0;
                        if (isset($res['shipcompany'])) {
                            $mdata['freshship'] = 1;
                            $mdata['shipcompany'] = $res['shipcompany'];
                        }
                        if (isset($res['billcompany'])) {
                            $mdata['freshbill'] = 1;
                            $mdata['billcompany'] = $res['billcompany'];
                        }
                        if ($fldname=='balance_manage') {
                            $leadorder = usersession($ordersession);
                            $order = $leadorder['order'];
                            $mdata['appcontent'] = $this->load->view('leadordernew/balanceapp_view', ['edit' => 1, 'balance_term' => $order['balance_term'], 'credit_appdue' => $order['credit_appdue'], 'balance_manage' => $order['balance_manage']], TRUE);
                        }
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function change_order_findata()
    {
        $mdata=array();
        $postdata=$this->input->post();
        $ordersession = ifset($postdata, 'ordersession', 0);

        $leadorder=usersession($ordersession);
        if (empty($leadorder)) {
            $error=$this->restore_orderdata_error;
        } else {
            // Lock Edit Record
            $locres=$this->_lockorder($leadorder);
            if ($locres['result']==$this->error_result) {
                $leadorder=usersession($ordersession, NULL);
                $error=$locres['msg'];
                $this->ajaxResponse($mdata, $error);
            }
            if (!isset($postdata['entity']) || !isset($postdata['fldname']) || !isset($postdata['newval'])) {
                $error='Changes parameter is not full';
            } else {
                $entity = $postdata['entity'];
                $fldname = $postdata['fldname'];
                $newval = floatval(str_replace('$', '', $postdata['newval']));

                $res=$this->leadorder_model->change_order_input($leadorder, $entity, $fldname, $newval, $ordersession);
                $error=$res['msg'];
                if (isset($res['old_value'])) {
                    $mdata['old_value']=$res['old_value'];
                }
                if ($res['result']==$this->success_result) {
                    $error='';
                    $leadorder = usersession($ordersession);
                    $order = $leadorder['order'];
                    $subtotal=$order['item_cost']+$order['item_imprint']+floatval($order['mischrg_val1'])+floatval($order['mischrg_val2'])-floatval($order['discount_val']);
                    $mdata['item_cost']=MoneyOutput($subtotal);
                    $mdata['revenue'] = MoneyOutput($order['revenue']);
                    $mdata['profitview'] = $this->_profit_data_view($order);
                    // New Balance Due link
                    if ($order['brand']=='SR') {
                        $checkoutlink = $this->config->item('srcheckoutlink').$order['checkout_link'];
                    } else {
                        $checkoutlink = $this->config->item('btcheckoutlink').$order['checkout_link'];;
                    }
                    $mdata['total_due']=$this->load->view('leadordernew/balancedue_view', ['order' => $order, 'checkoutlink' => $checkoutlink], TRUE);
                }
            }
        }
        // Calc new period for lock
        $mdata['loctime']=$this->_leadorder_locktime();
        $this->ajaxResponse($mdata, $error);
    }

    public function saveneworderitem()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                } else {
                    $orderitem_id = ifset($postdata, 'orderitem_id',0);
                    $item_id = ifset($postdata, 'item_id', 0);
                    if (empty($item_id)) {
                        $error = 'Select Item';
                    } elseif (empty($orderitem_id)) {
                        $error = 'Select Order Item';
                    } else {
                        $res = $this->leadorder_model->saveneworderitem($leadorder, $item_id, $orderitem_id, $ordersession);
                        $error = $res['msg'];
                        if ($res['result']==$this->success_result) {
                            $error = '';
                            $item = $res['item'];
                            // Prepare out
                            $special = 0;
                            if ($item['item_id']<0) {
                                $special = 1;
                            }
                            $mdata['special'] = $special;
                            $options = [
                                'order_item_id' => $orderitem_id,
                                'item_id' => $item_id,
                                'item_color' => $item['items'][0]['item_color'],
                                'colors' => $item['colors'],
                                'qty' => $item['item_qty'],
                                'price' => $item['base_price'],
                            ];
                            if ($special==0) {
                                // if ($res['brand']=='SR') {
                                if ($res['inventoryitem']==1) {
                                    $mdata['outcolors'] = $this->load->view('leadordernew/sradditem_color_view', $options, true);
                                } else {
                                    $mdata['outcolors'] = $this->load->view('leadordernew/item_color_choice', $options, true);
                                }
                            } else {
                                $mdata['outcolors'] = '&nbsp;';
                            }
                            $mdata['qty'] = $this->load->view('leadordernew/additem_qty_view', $options, TRUE); // $item['item_qty']
                            $mdata['price'] = $this->load->view('leadordernew/additem_price_view', $options, TRUE); // $item['base_price']
                            $mdata['subtotal'] = MoneyOutput($item['item_subtotal']);
                            $mdata['brand'] = $res['brand'];
                            $mdata['inventoryitem'] = $res['inventoryitem'];
                            $mdata['mischrg_label1'] = $res['mischrg_label1'];
                            $mdata['mischrg_value1'] = $res['mischrg_value1'];
                        }
                    }
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }


    // Inventory Item
    public function inventoryitem()
    {
        if ($this->isAjax()) {
            $mdata=[];
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                } else {
                    $orderitem_id = ifset($postdata, 'orderitem_id',0);
                    $itemstatus = ifset($postdata, 'itemstatus',0);
                    if (empty($orderitem_id)) {
                        $error = 'Select Order Item';
                    } else {
                        $res = $this->leadorder_model->orderiteminventory($leadorder, $orderitem_id, $ordersession);
                        $error = $res['msg'];
                        if ($res['result']==$this->success_result) {
                            $error = '';
                            $options = [
                                'onboats' => $res['onboats'],
                                'invents' => $res['invents'],
                                'itemstatus' => $itemstatus,
                            ];
                            $mdata['content'] = $this->load->view('leadordernew/itemcolor_inventory_view', $options, TRUE);
                        }
                    }
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function saveneworderitemparam()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata=$this->input->post();
            $ordersession= ifset($postdata, 'ordersession','unkn');
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $orderitem_id = ifset($postdata, 'orderitem_id',0);
                $paramname = ifset($postdata,'paramname','');
                $newval = ifset($postdata, 'newval', '');
                if (empty($orderitem_id)) {
                    $error = 'Select Order Item';
                } elseif (empty($paramname)) {
                    $error = 'Empty Parameter';
                } else {
                    $res = $this->leadorder_model->saveneworderitemparam($leadorder, $orderitem_id, $paramname, $newval, $ordersession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                        $options = [
                            'order_item_id' => $orderitem_id,
                            'item_id' => $res['item_id'],
                            'item_color' => $res['color'],
                            'colors' => $res['colors'],
                            'qty' => $res['item_qty'],
                            'price' => $res['base_price'],
                        ];
                        // if ($res['brand']=='SR') {
                        if ($res['inventory']==1) {
                            $mdata['outcolors'] = $this->load->view('leadordernew/sradditem_color_view', $options, true);
                        } else {
                            $mdata['outcolors'] = $this->load->view('leadordernew/item_color_choice', $options, true);
                        }
                        $mdata['qty'] = $this->load->view('leadordernew/additem_qty_view', $options, TRUE); // $item['item_qty']
                        $mdata['price'] = $this->load->view('leadordernew/additem_price_view', $options, TRUE); // $item['base_price']
                        $mdata['subtotal'] = MoneyOutput($res['item_subtotal']);
                        $mdata['brand'] = $res['brand'];
                        $mdata['inventory'] = $res['inventory'];
                    }
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Imprints for new item
    public function neworderitemimprints()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession= ifset($postdata, 'ordersession','unkn');
            $leadorder = usersession($ordersession);
            $edit = ifset($postdata, 'edit',1);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres = $this->_lockorder($leadorder);
                if ($locres['result'] == $this->error_result) {
                    $leadorder = usersession($ordersession, NULL);
                    $error = $locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $orderitem_id = ifset($postdata, 'orderitem_id', 0);
                $imprdata = $this->_prepare_imprint_details($leadorder, $orderitem_id, $ordersession, $edit, 'new');
                $error = $imprdata['msg'];
                if ($imprdata['result']==$this->success_result) {
                    $error = '';
                    $mdata['imprintview'] = $imprdata['content'];
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);

        }
        show_404();
    }

    public function imprintdetails_blankorder() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $imprintdetails=$postdata['imprintsession'];
                $imprint_details=usersession($imprintdetails);
                if (empty($imprint_details)) {
                    $error=$this->restore_orderdata_error;
                } else {
                    $newval=$this->input->post('newval');
                    $res=$this->leadorder_model->imprintdetails_blankorder($imprint_details, $newval, $imprintdetails);
                    if ($res['result']==$this->error_result) {
                        $error=$res['msg'];
                    }
                }

            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Save changes in Imprint Details
    public function imprintdetails_change() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_orderdata_error;
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);

            if (!empty($leadorder)) {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $imprintdetails=$postdata['imprintsession'];
                $imprint_details=usersession($imprintdetails);
                $error=$this->restore_orderdata_error;
                if (!empty($imprint_details)) {
                    $error='Enter all Parameters for change';
                    if (isset($postdata['details']) && !empty($postdata['details']) && isset($postdata['fldname']) && !empty($postdata['fldname'])) {
                        $fldname=$postdata['fldname'];
                        $order_imprindetail_id=$postdata['details'];
                        $newval=$postdata['newval'];
                        $res=$this->leadorder_model->change_imprint_details($imprint_details, $order_imprindetail_id, $fldname, $newval, $imprintdetails);
                        $error=$res['msg'];
                        if ($res['result']==$this->success_result) {
                            $error='';
                            $mdata['fldname']=$fldname;
                            $mdata['details']=$order_imprindetail_id;
                            $mdata['newval']=$newval;
                            if ($fldname=='imprint_type') {
                                $mdata['setup']=  number_format($res['setup'],2,'.','');
                                if ($newval=='NEW') {
                                } else {
                                    $mdata['class']=$res['class'];
                                }
                            }
                        }
                        // Calc new period for lock
                        $mdata['loctime'] = $this->_leadorder_locktime();
                    }
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Save Repeat Note
    public function repeatnote_save() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $imprintdetails=$postdata['imprintsession'];
                $imprint_details=usersession($imprintdetails);
                if (empty($imprint_details)) {
                    $error=$this->restore_orderdata_error;
                } else {
                    $detail_id=$postdata['detail_id'];
                    $repeat_note=$postdata['repeat_note'];
                    $res=$this->leadorder_model->save_repeat_note($imprint_details, $repeat_note, $detail_id, $imprintdetails);
                    if ($res['result']==$this->error_result) {
                        $error=$res['msg'];
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Save Imprint details
    public function save_imprintdetails()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            $imprintdetails=$postdata['imprintsession'];
            $imprint_details=usersession($imprintdetails);

            if (empty($imprint_details)) {
                $error=$this->restore_orderdata_error;
            } elseif (empty ($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }

                $res=$this->leadorder_model->save_imprintdetails($leadorder, $imprint_details, $ordersession, $imprintdetails);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $leadorder = usersession($ordersession);
                    $items = $leadorder['order_items'];
                    $order = $leadorder['order'];
                    $shipping = $leadorder['shipping'];
                    // Add items list
                    $this->load->model('orders_model');
                    $dboptions=array(
                        'exclude'=>array(-4, -5, -2),
                        'brand' => ($leadorder['order']['brand']=='SR') ? 'SR' : 'BT',
                    );
                    $itemslist = $this->orders_model->get_item_list($dboptions);
                    $mdata['itemsview'] = $this->load->view('leadordernew/items_data_edit', ['items' => $items, 'itemslist' => $itemslist], TRUE);
                    // New revenue
                    $mdata['order_revenue']=MoneyOutput($order['revenue']);
                    // ???
                    $mdata['shipping']=$order['shipping'];
                    // New Item subtotal
                    $subtotal=$order['item_cost']+$order['item_imprint']+floatval($order['mischrg_val1'])+floatval($order['mischrg_val2'])-floatval($order['discount_val']);
                    $mdata['item_subtotal']=MoneyOutput($subtotal);
                    // New Balance Due link
                    if ($order['brand']=='SR') {
                        $checkoutlink = $this->config->item('srcheckoutlink').$order['checkout_link'];
                    } else {
                        $checkoutlink = $this->config->item('btcheckoutlink').$order['checkout_link'];;
                    }
                    $mdata['total_due']=$this->load->view('leadordernew/balancedue_view', ['order' => $order, 'checkoutlink' => $checkoutlink], TRUE);
                    // Tax
                    $mdata['tax']=MoneyOutput($order['tax']);
                    $mdata['profitview'] = $this->_profit_data_view($order);
                    // Tracking
                    $shipstatus = $this->leadorder_model->_leadorderview_shipping_status($leadorder);
                    $mdata['tracking'] = $this->_prepare_tracking_content($leadorder['order_items'], $shipstatus, 1);
                    // Shipping dates
                    if ($this->USR_ROLE==$this->adminrole) {
                        $mdata['shipdata'] = (empty($shipping['shipdate']) ? '' : date('m/d/Y',$shipping['shipdate']));
                        $mdata['arrivedate'] = empty($shipping['arrive_date']) ? '' : date('m/d/Y', $shipping['arrive_date']);
                        $mdata['shipadmin'] = 1;
                    } else {
                        $mdata['shipdata'] = (empty($shipping['shipdate']) ? '' : date('m/d/y',$shipping['shipdate']));
                        $mdata['arrivedate'] = empty($shipping['arrive_date']) ? '' : date('m/d/y', $shipping['arrive_date']);
                        $mdata['shipadmin'] = 0;
                    }
                    $mdata['cntshipaddr'] = count($leadorder['shipping_address']);
                    if ($mdata['cntshipaddr']==1) {
                        $shipaddr = $leadorder['shipping_address'][0];
                        $mdata['shipdateaddr'] = (empty($shipping['shipdate']) ? '' : date('M j',$shipping['shipdate']));
                        //    empty($shipaddr['ship_date']) ? $this->emptycontent : date('M j', $shipaddr['ship_date']);
                        $mdata['arrivdateaddr'] = empty($shipaddr['arrive_date']) ? $this->emptycontent : date('M j', $shipaddr['arrive_date']);
                    }
                    $mdata['shiprebuild'] = $res['shiprebuild'];
                    if ($res['shiprebuild']==1) {
                        // Rebuild Ship list
                        $rushview = '';
                        if (isset($shipping['out_rushlist']['rush']) && count($shipping['out_rushlist']['rush'])>0) {
                            $rushview = $this->load->view('leadordernew/rushlist_view', ['rushlists' => $shipping['out_rushlist']['rush']], TRUE);
                        }
                        $mdata['rushview'] = $rushview;
                        $mdata['rush_price'] = $shipping['rush_price'];
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function showinventory()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $error = $this->restore_orderdata_error;
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (!empty($leadorder)) {
                $order_item_id = ifset($postdata,'item_id',0);
                if (empty($order_item_id)) {
                    $error = 'Empty Item';
                } else {
                    $res = $this->leadorder_model->show_iteminvent($leadorder, $order_item_id, $ordersession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                        $options = [
                            'onboats' => $res['onboats'],
                            'invents' => $res['invents'],
                            'itemstatus' => 1,
                        ];
                        $mdata['content'] = $this->load->view('leadordernew/itemcolor_inventory_view', $options, TRUE);
                    }
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Prepare Item Imprints
    private function _prepare_imprint_details($leadorder, $newitem, $ordersession, $edit, $itemstatus='old') {
        $out = ['result' => $this->error_result, 'msg' => 'Unknown Error'];
        $res=$this->leadorder_model->prepare_imprint_details($leadorder, $newitem, $ordersession);
        if ($res['result']==$this->error_result) {
            $out['msg']=$res['msg'];
        } else {
            $out['result'] = $this->success_result;
            $details = $res['imprint_details'];
            $order_blank = $res['order_blank'];
            $item_id = $res['item_id'];
            if ($order_blank == 0) {
                $chkactiv = 0;
                foreach ($details as $row) {
                    if ($row['active'] == 1) {
                        $chkactiv = 1;
                        break;
                    }
                }
                if ($chkactiv == 0) {
                    $details[0]['active'] = 1;
                }
            }
            // Prepare View
            $imptintid = 'imprintdetails' . uniq_link(15);
            $options = array(
                'details' => $details,
                'item_number' => $res['item_number'],
                'order_blank' => $order_blank,
                'imprints' => $res['imprints'],
                'numlocs' => count($res['imprints']),
                'item_name' => $res['item_name'],
                'imprintsession' => $imptintid,
                'custom' => ($res['item_id'] == $this->config->item('custom_id') || $res['item_id'] == $this->config->item('other_id')) ? 1 : 0,
                'brand' => $res['brand'],
                'edit' => $edit,
            );
            $out['content'] = $this->load->view('leadordernew/imprint_details_edit', $options, TRUE);
            if ($edit == 1) {
                $imprintdetails = array(
                    'imprint_details' => $details,
                    'order_blank' => $order_blank,
                    'order_item_id' => $newitem,
                    'item_id' => $item_id,
                    'brand' => $res['brand'],
                    'itemstatus' => $itemstatus,
                );
                usersession($imptintid, $imprintdetails);
            }
        }
        return $out;
    }

    public function change_itemparams()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres = $this->_lockorder($leadorder);
                if ($locres['result'] == $this->error_result) {
                    $leadorder = usersession($ordersession, NULL);
                    $error = $locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $entity = ifset($postdata, 'entity', '');
                if (empty($entity)) {
                    $error = 'Empty Needed Parameter';
                    $this->ajaxResponse($mdata, $error);
                }
                $oldshipcost = $leadorder['order']['shipping'];
                $mdata['fldtype'] = $entity;
                if ($entity == 'item') {
                    if (!isset($postdata['fldname']) || !isset($postdata['item']) || !isset($postdata['newval']) || !isset($postdata['order_item'])) {
                        $error = 'Empty Needed Parameter';
                        $this->ajaxResponse($mdata, $error);
                    }
                    $fldname = $postdata['fldname'];
                    $item_id = $postdata['item'];
                    $newval = $postdata['newval'];
                    $order_item_id = $postdata['order_item'];
                    $mdata['item'] = $item_id;
                    $mdata['order_item'] = $order_item_id;
                    $res = $this->leadorder_model->change_items($leadorder, $order_item_id, $item_id, $fldname, $newval, $ordersession);
                    $error = $res['msg'];
                    if ($res['result'] == $this->success_result) {
                        $error = '';
                        // Price class and title
//                        $mdata['price_class']=$res['price_class'];
//                        $mdata['price_title']='';
//                        if ($res['price_class']=='warningprice') {
//                            $mdata['price_title']=(empty($res['price_title']) ? '' : 'Base price '.MoneyOutput($res['price_title']));
//                        }
                        $mdata['item_price']=$res['prices'];
                        $mdata['subtotals']=$res['subtotals'];

                        $leadorder=usersession($ordersession);
                        $order=$leadorder['order'];
                        $mdata['order_revenue']=empty($order['revenue']) ? $this->emptycontent : MoneyOutput($order['revenue']);

                        $subtotal=$order['item_cost']+$order['item_imprint']+floatval($order['mischrg_val1'])+floatval($order['mischrg_val2'])-floatval($order['discount_val']);
                        $mdata['item_subtotal'] = empty($subtotal) ? $this->emptycontent : MoneyOutput($subtotal);

                        $shipping=$leadorder['shipping'];
                        $shipping_address=$leadorder['shipping_address'];
                        $mdata['shipcalc'] = $res['shipcalc'];
                        $mdata['shipdate'] = $shipping['shipdate'];
                        $mdata['rush_price'] = $shipping['rush_price'];
                        $mdata['is_shipping'] = $order['is_shipping'];
                        $mdata['shipping'] = $order['shipping'];
                        $mdata['cntshipadrr'] = count($shipping_address);
                        // Total Due
                        if ($order['brand']=='SR') {
                            $checkoutlink = $this->config->item('srcheckoutlink').$order['checkout_link'];
                        } else {
                            $checkoutlink = $this->config->item('btcheckoutlink').$order['checkout_link'];;
                        }
                        $mdata['total_due']=$this->load->view('leadordernew/balancedue_view', ['order' => $order, 'checkoutlink' => $checkoutlink], TRUE);
                        // Shipping
                        $mdata['shipping'] = $order['shipping'];
                        // Profit
                        $mdata['profit_content']=$this->_profit_data_view($order);
                        // Imprint details
                        $order_items=$res['items'];
                        $imprint_options = [
                            'order_item_id'=>$order_items['order_item_id'],
                            'imprints'=>$order_items['imprints'],
                        ];
                        $mdata['imprint_content']=$this->load->view('leadordernew/imprint_data_view', $imprint_options, TRUE);
                        // Trackings
                        $mdata['trackcode'] = 0;
                        if ($postdata['fldname']=='item_qty' || $postdata['fldname']=='item_description' || $postdata['fldname']=='item_color') {
                            $mdata['trackcode'] = 1;
                            $shipstatus = $this->leadorder_model->_leadorderview_shipping_status($leadorder);
                            $mdata['tracking'] = $this->_prepare_tracking_content($leadorder['order_items'], $shipstatus, 1);
                        }
                        $mdata['warning']=0;
                        if ($order['shipping']!=$oldshipcost && $oldshipcost!=0 && $order['order_id']>0) {
                            $mdata['warning']=1;
                            $options = [
                                'newship' => $order['shipping'],
                                'citychange' => 0,
                                'costchange' => 1,
                                'oldship' => $oldshipcost,
                            ];
                            // Prepare new view
                            $mdata['shipwarn']=$this->_shipwarning_confirm_view($options); // $oldshipcost, $order['shipping']
                        }
                        $mdata['cntaddr'] = count($leadorder['shipping_address']);
                        if ($mdata['cntaddr']>1) {
                            // Tax
                            $mdata['tax']=empty($order['tax']) ? '' : MoneyOutput($order['tax']);
                        } else {
                            $shipaddress = $leadorder['shipping_address'][0];
                            $mdata['tax']=($shipaddress['tax_exempt']==1 ? '' : MoneyOutput($shipaddress['tax']));
                        }
                        if ($mdata['shipcalc']==1) {
                            // changed ship details
                            if (count($shipping_address)>1) {

                            } else {
                                $mdata['shiprates'] = $this->load->view('leadordernew/shiprates_view', ['address' => $shipping_address[0]['order_shipaddr_id'],'shipcosts' => $shipping_address[0]['shipping_costs']], TRUE);
                            }
                        }
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function add_itemcolor() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                if (!isset($postdata['order_item']) && !empty($postdata['order_item'])) {
                    $error='Empty Needed Parameter';
                    $this->ajaxResponse($mdata, $error);
                }
                $order_item_id=$postdata['order_item'];
                // $item_id=$postdata['item'];
                $item_id = -1;
                $res=$this->leadorder_model->add_itemcolor($leadorder, $order_item_id, $item_id, $ordersession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $leadorder = usersession($ordersession);
                    $items = $leadorder['order_items'];
                    $order = $leadorder['order'];
                    // Add items list
                    $this->load->model('orders_model');
                    $dboptions=array(
                        'exclude'=>array(-4, -5, -2),
                        'brand' => ($leadorder['order']['brand']=='SR') ? 'SR' : 'BT',
                    );
                    $itemslist = $this->orders_model->get_item_list($dboptions);
                    $mdata['itemsview'] = $this->load->view('leadordernew/items_data_edit', ['items' => $items, 'itemslist' => $itemslist], TRUE);
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function preparenewitem()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres = $this->_lockorder($leadorder);
                if ($locres['result'] == $this->error_result) {
                    $leadorder = usersession($ordersession, NULL);
                    $error = $locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                } else {
                    $res = $this->leadorder_model->preparenewitem($leadorder, $ordersession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                        $leadorder = usersession($ordersession);
                        $order = $leadorder['order'];
                        $orderitem = $res['newitem'];
                        $dboptions=array(
                            'exclude'=>array(-4, -5, -2),
                            'brand' => ($order['brand']=='SR') ? 'SR' : 'BT',
                        );
                        $this->load->model('orders_model');
                        $itemslist = $this->orders_model->get_item_list($dboptions);
                        $mdata['content'] = $this->load->view('leadordernew/itemadd_data_view', array('items' => $orderitem['items'], 'itemslist' => $itemslist), TRUE);
                    }
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Remove item color
    public function remove_item_color()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata=$this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                $locres = $this->_lockorder($leadorder);
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $order_item_id = ifset($postdata, 'orderitem_id', 0);
                $item_id = ifset($postdata, 'item', 0);
                $error = 'Empty Needed Parameter';
                if (!empty($order_item_id) && !empty($item_id)) {
                    $res = $this->leadorder_model->remove_orderitem_color($leadorder, $order_item_id, $item_id, $ordersession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                        $leadorder = usersession($ordersession);
                        $items = $leadorder['order_items'];
                        $order = $leadorder['order'];
                        // Add items list
                        $this->load->model('orders_model');
                        $dboptions=array(
                            'exclude'=>array(-4, -5, -2),
                            'brand' => ($leadorder['order']['brand']=='SR') ? 'SR' : 'BT',
                        );
                        $itemslist = $this->orders_model->get_item_list($dboptions);
                        $mdata['itemsview'] = $this->load->view('leadordernew/items_data_edit', ['items' => $items, 'itemslist' => $itemslist], TRUE);
                        // Total
                        $mdata['order_revenue']=MoneyOutput($order['revenue']);
                        // Subtotal
                        $subtotal=$order['item_cost']+$order['item_imprint']+floatval($order['mischrg_val1'])+floatval($order['mischrg_val2'])-floatval($order['discount_val']);
                        $mdata['item_subtotal'] = empty($subtotal) ? $this->emptycontent : MoneyOutput($subtotal);

//                        $shipping = $leadorder['shipping'];
//                        $shipping_address = $leadorder['shipping_address'];
//                        $shipdocs = (isset($leadorder['shipdocs']) ? $leadorder['shipdocs'] : array());
//                        $mdata['shipdate'] = $shipping['shipdate'];
//                        $mdata['rush_price'] = $shipping['rush_price'];
//                        $mdata['is_shipping'] = $order['is_shipping'];
//                        $mdata['shipping'] = $order['shipping'];
//                        $mdata['cntshipadrr'] = count($shipping_address);
                        // Total Due
                        if ($order['brand']=='SR') {
                            $checkoutlink = $this->config->item('srcheckoutlink').$order['checkout_link'];
                        } else {
                            $checkoutlink = $this->config->item('btcheckoutlink').$order['checkout_link'];;
                        }
                        $mdata['total_due']=$this->load->view('leadordernew/balancedue_view', ['order' => $order, 'checkoutlink' => $checkoutlink], TRUE);
                        // Tax
                        $mdata['tax']=MoneyOutput($order['tax']);
                        // Profit
                        $mdata['profitview']=$this->_profit_data_view($order);
                        // Tracking
                        $shipstatus = $this->leadorder_model->_leadorderview_shipping_status($leadorder);
                        $mdata['tracking'] = $this->_prepare_tracking_content($leadorder['order_items'], $shipstatus, 1);
                    }
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function change_order_shipping()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $error='Changes parameter is not full';
                if (isset($postdata['fldname']) && isset($postdata['newval']) && isset($postdata['entity'])) {
                    $entity=$postdata['entity'];
                    $fldname=$postdata['fldname'];
                    $newval=$postdata['newval'];

                    $res = $this->leadorder_model->change_order_shipping($leadorder, $entity, $fldname, $newval, $ordersession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error='';
                        $leadorder = usersession($ordersession);
                        $shipping = $leadorder['shipping'];
                        $mdata['rush_price'] = $shipping['rush_price'];
                        $shipaddress = $leadorder['shipping_address'];
                        $mdata['cntship'] = count($shipaddress);
                        $mdata['viewrates'] = 0;
                        if (count($shipaddress)==1) {
                            // Prepare new ship cost popup
                            $shipcosts = $shipaddress[0]['shipping_costs'];
                            if (count($shipcosts)>0) {
                                $mdata['viewrates'] = 1;
                                $mdata['shiprates'] = $this->load->view('leadordernew/shiprates_view', ['address'=> $shipaddress[0]['order_shipaddr_id'],'shipcosts' => $shipcosts], TRUE);
                            }
                            $mdata['adrshipdate'] = (empty($shipping['shipdate']) ? $this->emptycontent : date('M j', $shipping['shipdate']));
                            $mdata['adrarrivdate'] = (empty($shipping['arrive_date']) ? $this->emptycontent : date('M j', $shipping['arrive_date']));
                        } elseif (count($shipaddress)>1) {
                            // Prepare Multiship address view
//                            $shipoptions = [
//                                'addresses' => $res['shipping_address'],
//                                'shipping' => $res['shipping'],
//                                'shipdocs' => $res['shipdocs'],
//                                'order' => $res['order'],
//                                'edit' => $edit,
//                            ];
//                            $shiptaxview = $this->CI->load->view('leadordernew/shipaddres_multiple_view', $shipoptions, TRUE);;
                        }
                        $order = $leadorder['order'];
                        $mdata['order_revenue']=MoneyOutput($order['revenue']);
                        // Total Due
                        if ($order['brand']=='SR') {
                            $checkoutlink = $this->config->item('srcheckoutlink').$order['checkout_link'];
                        } else {
                            $checkoutlink = $this->config->item('btcheckoutlink').$order['checkout_link'];;
                        }
                        $mdata['total_due']=$this->load->view('leadordernew/balancedue_view', ['order' => $order, 'checkoutlink' => $checkoutlink], TRUE);
                        // Tax
                        $mdata['tax']=MoneyOutput($order['tax']);
                        // Profit
                        $mdata['profit_content']=$this->_profit_data_view($order);
                        // Dates
                        if ($this->USR_ROLE==$this->adminrole) {
                            $mdata['shipadmin'] = 1;
                            $mdata['ordshipdate'] = (empty($shipping['shipdate']) ? '' : date('m/d/Y', $shipping['shipdate']));
                            $mdata['ordarrivdate'] = (empty($shipping['arrive_date']) ? '' : date('m/d/Y', $shipping['arrive_date']));
                        } else {
                            $mdata['shipadmin'] = 0;
                            $mdata['ordshipdate'] = (empty($shipping['shipdate']) ? $this->emptycontent : date('m/d/y', $shipping['shipdate']));
                            $mdata['ordarrivdate'] = (empty($shipping['arrive_date']) ? $this->emptycontent : date('m/d/y', $shipping['arrive_date']));
                        }
                        $dateoptions=array(
                            'edit'=>1,
                            'shipping'=>$shipping,
                            'user_role' => $this->USR_ROLE,
                        );
                        $mdata['shipdates_content']=$this->load->view('leadorderdetails/shipping_dates_edit', $dateoptions, TRUE);
                    }
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Change ship address details
    public function change_shipadrress()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $postdata=$this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }

                if (!isset($postdata['fldname']) || !isset($postdata['newval']) || !isset($postdata['shipadr'])) {
                    $error='Changes parameter is not full';
                } else {
                    $oldshipcost=$leadorder['order']['shipping'];
                    $shipaddr_id=$postdata['shipadr'];
                    $fldname=$postdata['fldname'];
                    $newval=$postdata['newval'];
                    $mdata['fldname']=$fldname;
                    $mdata['shipaddress']=$shipaddr_id;
                    $res=$this->leadorder_model->change_shipaddres($leadorder, $shipaddr_id, $fldname, $newval, $ordersession);
                    $error=$res['msg'];
                    if (isset($res['old_value'])) {
                        $mdata['old_value']=$res['old_value'];
                    }
                    if ($res['result']==$this->success_result) {
                        $error='';
                        $leadorder=usersession($ordersession);
                        $order=$leadorder['order'];
                        $mdata['warning']=0;
                        if ($res['multicity']!==0 || ($order['shipping']!=$oldshipcost && $oldshipcost!=0)) {
                            $mdata['warning']=1;
                            $options = [
                                'newship' => $order['shipping'],
                                'citychange' => 0,
                                'costchange' => 0,
                                'oldship' => 0,
                            ];
                            if ($res['multicity']!==0) {
                                $options['citylist'] = $res['validcity'];
                                $options['citychange'] = $shipaddr_id;
                            }
                            if ($order['shipping']!=$oldshipcost && $oldshipcost!=0 && $order['order_id'] > 0) {
                                $options['oldship'] = $oldshipcost;
                                $options['costchange'] = 1;
                            }
                            // $oldshipcost, $order['shipping']
                            // Prepare new view
                            $mdata['shipwarn']=$this->_shipwarning_confirm_view($options);
                        }

                        $shipping=$leadorder['shipping'];
                        $shipping_address=$leadorder['shipping_address'];
                        $mdata['order_revenue']=MoneyOutput($order['revenue']);
                        $mdata['shipdate']=$shipping['shipdate'];
                        $mdata['rush_price']=$shipping['rush_price'];
                        $mdata['is_shipping']=$order['is_shipping'];
                        $mdata['shipping']=$order['shipping'];
                        $mdata['cntshipadrr']=count($shipping_address);
                        $subtotal = $order['item_cost']+$order['item_imprint']+floatval($order['mischrg_val1'])+floatval($order['mischrg_val2'])-floatval($order['discount_val']);
                        $mdata['item_subtotal']=MoneyOutput($subtotal);
                        $mdata['ordersystem']=$leadorder['order_system'];
                        $mdata['balanceopen']=1;
                        if ($order['brand']=='SR') {
                            $checkoutlink = $this->config->item('srcheckoutlink').$order['checkout_link'];
                        } else {
                            $checkoutlink = $this->config->item('btcheckoutlink').$order['checkout_link'];;
                        }
                        $mdata['total_due']=$this->load->view('leadordernew/balancedue_view', ['order' => $order, 'checkoutlink' => $checkoutlink], TRUE);
                        $mdata['profit_content'] = $this->_profit_data_view($order);
                        $order_items = $leadorder['order_items'];
                        $mdata['trackcount'] = 0;
                        if (count($order_items)>0) {
                            $mdata['trackcount'] = 1;
                            $shipstatus = $this->leadorder_model->_leadorderview_shipping_status($leadorder);
                            $mdata['tracking'] = $this->_prepare_tracking_content($leadorder['order_items'], $shipstatus, 1);
                        }
                        $mdata['statenew'] = $mdata['taxnew'] = $mdata['city_refresh'] = 0;
                        $mdata['viewrates'] = 0;
                        if ($fldname=='country_id') {
                            $mdata['statenew'] = 1;
                            $mdata['taxnew'] = 1;
                            if (count($res['states'])==0) {
                                $mdata['stateview']='&nbsp;';
                            } else {
                                $stateoptions=array(
                                    'address' => $res['shipadr'],
                                    'states' => $res['states'],
                                    'edit' => 1,
                                );
                                $mdata['stateview']=$this->load->view('leadordernew/shipaddres_states_view', $stateoptions, TRUE);
                            }
                            if (count($shipping_address)==1) {
                                $mdata['countrycode'] = $shipping_address[0]['out_country'];
                            }
                        } elseif ($fldname=='zip') {
                            $mdata['statenew'] = 2;
                            $mdata['taxnew'] = 1;
                            if ($mdata['cntshipadrr']==1) {
//                                $shipcost=$res['shipadr']['shipping_costs'];
//                                $costoptions=array(
//                                    'shipadr'=>$res['shipadr']['order_shipaddr_id'],
//                                    'shipcost'=>$shipcost,
//                                );
//                                $mdata['shipcost']=$this->load->view('leadorderdetails/ship_cost_edit', $costoptions, TRUE);
                                // New Shipping Rates
                                $shipcosts = $res['shipadr']['shipping_costs'];
                                if (count($shipcosts)>0) {
                                    $costoptions = [
                                        'address'=>$res['shipadr']['order_shipaddr_id'],
                                        'shipcosts'=>$shipcosts,
                                    ];
                                    $mdata['viewrates'] = 1;
                                    $mdata['shiprates'] = $this->load->view('leadordernew/shiprates_view', $costoptions, TRUE);
                                }
                                $mdata['city']=$res['shipadr']['city'];
                                $mdata['state_id']=$res['shipadr']['state_id'];
                                $mdata['city_refresh'] = 1;
                            } else {
                                //
                            }
                        } elseif ($fldname=='state_id') {
                            $mdata['taxnew'] = 1;
                        }
                        if ($mdata['cntshipadrr']==1) {
                            $shipaddr=$shipping_address[0];
                            if ($mdata['taxnew']==1) {
                                $taxoptions = [
                                    'address' => $shipaddr,
                                    'edit' => 1,
                                ];
                                $mdata['taxview'] = $this->load->view('leadordernew/tax_data_view', $taxoptions, TRUE);
                            }
                            $mdata['tax'] = ($shipaddr['tax_exempt']==1 ? '' : MoneyOutput($shipaddr['sales_tax']));
                            $mdata['addresscopy'] = $this->shipping_model->prepare_shipaddress($shipaddr);
                            $mdata['cntcode'] = $shipaddr['out_country'];
//                            if ($fldname=='country_id') {
//                                $mdata['addressline'] = $this->load->view('leadorderdetails/shipaddresline_view', ['shipadr' => $shipaddr], true);
//                            }
                            $mdata['adrshipdate'] = (empty($shipping['shipdate']) ? $this->emptycontent : date('M j', $shipping['shipdate']));
                            $mdata['adrarrivdate'] = (empty($shipping['arrive_date']) ? $this->emptycontent : date('M j', $shipping['arrive_date']));
                        }
                        if ($this->USR_ROLE==$this->adminrole) {
                            $mdata['shipadmin'] = 1;
                            $mdata['ordshipdate'] = (empty($shipping['shipdate']) ? '' : date('m/d/Y', $shipping['shipdate']));
                            $mdata['ordarrivdate'] = (empty($shipping['arrive_date']) ? '' : date('m/d/Y', $shipping['arrive_date']));
                        } else {
                            $mdata['shipadmin'] = 0;
                            $mdata['ordshipdate'] = (empty($shipping['shipdate']) ? $this->emptycontent : date('m/d/y', $shipping['shipdate']));
                            $mdata['ordarrivdate'] = (empty($shipping['arrive_date']) ? $this->emptycontent : date('m/d/y', $shipping['arrive_date']));
                        }
                        $dateoptions=array(
                            'edit'=>1,
                            'shipping'=>$shipping,
                            'user_role' => $this->USR_ROLE,
                        );
                        $mdata['shipdates_content']=$this->load->view('leadorderdetails/shipping_dates_edit', $dateoptions, TRUE);
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function taxexcptdocsave()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = (isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error = $locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $shipadr = $postdata['shipadr'];
                $newdoc = $postdata['newdoc'];
                $srcname = $postdata['srcname'];
                $res = $this->leadorder_model->save_newtaxdoc($leadorder, $shipadr, $newdoc, $srcname, $ordersession);
                $error = $res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Multi Address Popup View / Edit
    public function multishipview() {
        if ($this->isAjax()) {
            $mdata=array();
            $this->load->model('shipping_model');
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $postdata=$this->input->post();
                $edit=(isset($postdata['edit']) ? $postdata['edit'] : 0);
                $manage=(isset($postdata['manage']) ? $postdata['manage'] : 1);
                $order=$leadorder['order'];
                $order_qty=$order['order_qty'];
                $shipping=$leadorder['shipping'];
                $shipping_address = $leadorder['shipping_address'];
                $countries = $this->shipping_model->get_countries_list(['orderby' => 'sort']);
                // Start collect shipaddress
                if (count($shipping_address)==1) {
                    $shipping_address[0]['item_qty'] = $order_qty;
                }

                $shipaddrview = $this->template->build_shippadress_view($shipping_address, $shipping, $order_qty, $countries, $edit);
                $shipstotal = $this->template->build_shiptotals_view($shipping_address, $order_qty);
                if (isset($shipping['out_rushlist']['rush'])) {
                    $rushlist=$shipping['out_rushlist']['rush'];
                } else {
                    $rushlist=[];
                }
                $rush_idx = (isset($shipping['rush_idx']) ? $shipping['rush_idx'] : '');

                $session_id='multiship'.uniq_link(15);
                $options=array(
                    'shipping'=>$shipping,
                    'edit'=>$edit,
                    // 'shipping_address' =>
                    'shipaddrview' => $shipaddrview,
                    'order_qty' => $order_qty,
                    'numadderss' => count($shipping_address),
                    'totals_view'=>$shipstotal,
                    'manage' => $manage,
                    'shipsession' => $session_id,
                    'countries' => $countries,
                    'rushlist' => $rushlist,
                    'rush_idx' => $rush_idx,
                );

                $mdata['content']=$this->load->view('leadordernew/multiship_popup_view', $options, TRUE);

                if ($edit==1) {
                    // Add session for manipulate
                    $multishipping=array(
                        'shipping'=>$shipping,
                        'shipping_address'=>$shipping_address,
                        'order'=>$order,
                        'order_items'=>$leadorder['order_items'],
                        'delrecords'=>$leadorder['delrecords'],
                    );
                    usersession($session_id,$multishipping);
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function update_autoaddressmulti()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $error = $this->restore_orderdata_error;
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (!empty($leadorder)) {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                usersession($ordersession, $leadorder);
                $shipsession=$postdata['shipsession'];
                $multishipping=usersession($shipsession);
                if (!empty($multishipping)) {
                    $res = $this->leadorder_model->update_autoaddress_multi($postdata, $multishipping, $shipsession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                        // Prepare output
                        $mdata['is_calc']=0;
                        $mdata['taxdata']=0;
                        $multishipping=usersession($shipsession);
                        $shipping_address=$multishipping['shipping_address'];
                        $order = $multishipping['order'];
                        $order_qty=$order['order_qty'];
                        $mdata['total_view']=$this->template->build_shiptotals_view($shipping_address, $order_qty);
                        $shipadr = $res['shipadr'];
                        $adridx=0;
                        foreach ($shipping_address as $adrrow) {
                            if ($adrrow['order_shipaddr_id']==$shipadr) {
                                break;
                            } else {
                                $adridx++;
                            }
                        }
                        $srow=$shipping_address[$adridx];
                        $mdata['address_1'] = $srow['ship_address1'];
                        $mdata['country'] = $srow['country_id'];
                        $mdata['city']=$srow['city'];
                        $mdata['zip'] = $srow['zip'];
                        $mdata['state_id']=$srow['state_id'];
                        // Build Content
                        $mdata['shipping']=number_format($srow['shipping'],2);
                        $mdata['tax']=number_format($srow['sales_tax'],2);
                        $mdata['arrivedate'] = (intval($srow['arrive_date'])==0 ? '' : date('m/d/Y', $srow['arrive_date']));
                        if ($res['shipcount']==1) {
                            $mdata['is_calc']=1;
                            $mdata['shipcount'] = 1;
                            $shipcost=$srow['shipping_costs'];
                            $costoptions=array(
                                'address'=>$srow['order_shipaddr_id'],
                                'shipcosts'=>$shipcost,
                                // 'costname'=>'shippingrate'.$srow['order_shipaddr_id'],
                            );
                            $mdata['cost_view']=$this->load->view('leadordernew/shiprates_view', $costoptions, TRUE);
                        }
                        $states=$res['states'];
                        if (count($states)==0) {
                            $mdata['stateview']='&nbsp;';
                            $mdata['shipstate'] = 0;
                        } else {
                            $mdata['shipstate'] = 1;
                            $stateoptions=array(
                                // 'shipadr'=>$res['shipadr'],
                                'shipadr'=>$srow,
                                'states'=>$res['states'],
                            );
                            $mdata['stateview']=$this->load->view('leadorderdetails/shipping_state_select', $stateoptions, TRUE);
                        }
                        $shipaddr=$srow;
                        if ($shipaddr['taxview']==0) {
                            $taxview=$this->load->view('leadorderdetails/tax_empty_view', array(), TRUE);
                        } else {
                            $taxview=$this->load->view('leadorderdetails/tax_data_edit', $shipaddr, TRUE);
                        }
                        $mdata['taxview']=$taxview;
                        $mdata['taxdata']=1;
                        $mdata['save_view']=checksaveview($shipping_address, $order_qty);
                        $mdata['viewadd'] = checknewshipaddres($shipping_address, $order_qty);
                    }
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function multiship_addaddress()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                usersession($ordersession, $leadorder);
                $shipsession=$postdata['shipsession'];
                $multishipping=usersession($shipsession);
                if (empty($multishipping)) {
                    $error=$this->restore_orderdata_error;
                } else {
                    $res=$this->leadorder_model->multiship_addadres($multishipping, $shipsession);
                    if ($res['result']==$this->error_result) {
                        $error=$res['msg'];
                    } else {
                        $shipping_address=$res['shipping_address'];
                        $mdata['numaddress']=count($shipping_address).' Addresses';
                        $shipping=$multishipping['shipping'];
                        $order=$multishipping['order'];
                        $order_qty=$order['order_qty'];
                        $this->load->model('shipping_model');
                        $countries = $this->shipping_model->get_countries_list(['orderby' => 'sort']);
                        $mdata['shipcontent']=$this->template->build_shippadress_view($shipping_address, $shipping, $order_qty, $countries, 1);
                        $mdata['total_view']=$this->template->build_shiptotals_view($shipping_address, $order_qty);
                        $mdata['save_view']=checksaveview($shipping_address, $order_qty);
                        $mdata['viewadd'] = checknewshipaddres($shipping_address, $order_qty);
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function change_multishiporder_item()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                usersession($ordersession, $leadorder);
                $shipsession=$postdata['shipsession'];
                $multishipping=usersession($shipsession);
                if (empty($multishipping)) {
                    $error=$this->restore_orderdata_error;
                } else {
                    $entity=$postdata['entity'];
                    $fldname=$postdata['fldname'];
                    $newval=$postdata['newval'];
                    if ($entity=='shipping' && $fldname=='event_date' && $newval!='') {
                        $newval=strtotime($newval);
                    }
                    $res=$this->leadorder_model->change_multishiporder_input($multishipping, $entity, $fldname, $newval, $shipsession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                        $multishipping=usersession($shipsession);
                        $shipping_address=$multishipping['shipping_address'];
                        $order=$multishipping['order'];
                        $order_qty=$order['order_qty'];
                        $shipping=$multishipping['shipping'];
                        if ($fldname=='rush_idx' && $entity=='shipping') {
                            $mdata['shipdate']=date('m/d/Y',$order['shipdate']);
                            $this->load->model('shipping_model');
                            $countries = $this->shipping_model->get_countries_list(['orderby' => 'sort']);
                            $mdata['shipcontent']=$this->template->build_shippadress_view($shipping_address, $shipping, $order_qty, $countries, 1);
                            $mdata['rush_price']=$shipping['rush_price'];
                        } elseif ($fldname=='event_date') {
                            if (empty($newval)) {
                                $mdata['event_date']='&nbsp;';
                            } else {
                                $mdata['event_date']=date('M j',$shipping['event_date']);
                            }
                        }
                        $mdata['total_view'] = $this->template->build_shiptotals_view($shipping_address, $order_qty);
                        $mdata['save_view'] = checksaveview($shipping_address, $order_qty);
                        $mdata['viewadd'] = checknewshipaddres($shipping_address, $order_qty);
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function change_multiship_adrress()
    {
        if ($this->isAjax()) {
            $mdata = array();
            $error = '';
            $postdata = $this->input->post();
            $ordersession = (isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres = $this->_lockorder($leadorder);
                if ($locres['result'] == $this->error_result) {
                    $leadorder = usersession($ordersession, NULL);
                    $error = $locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                usersession($ordersession, $leadorder);
                $shipsession = $postdata['shipsession'];
                $multishipping = usersession($shipsession);
                if (empty($multishipping)) {
                    $error = $this->restore_orderdata_error;
                } else {
                    $postdata = $this->input->post();
                    $shipadr = $postdata['shipadr'];
                    $fldname = $postdata['fldname'];
                    $newval = $postdata['newval'];
                    $order = $multishipping['order'];
                    $res = $this->leadorder_model->change_multishiporder_address($multishipping, $shipadr, $fldname, $newval, $order['brand'], $shipsession);
                    $error = $res['msg'];
                    if ($res['result'] == $this->success_result) {
                        $error = '';
                        $mdata['is_calc'] = 0;
                        $mdata['taxdata'] = 0;
                        $multishipping = usersession($shipsession);
                        $shipping_address = $multishipping['shipping_address'];
                        $order_qty = $order['order_qty'];
                        $mdata['total_view'] = $this->template->build_shiptotals_view($shipping_address, $order_qty);
                        $adridx = 0;
                        foreach ($shipping_address as $adrrow) {
                            if ($adrrow['order_shipaddr_id'] == $shipadr) {
                                break;
                            } else {
                                $adridx++;
                            }
                        }
                        $srow = $shipping_address[$adridx];
                        $mdata['city'] = $srow['city'];
                        $mdata['state_id'] = $srow['state_id'];
                        $mdata['statereview'] = 0;
                        // Build Content
                        $mdata['shiprate'] = number_format($srow['shipping'], 2);
                        $mdata['sales_tax'] = number_format($srow['sales_tax'], 2);
                        $mdata['arrivedate'] = (intval($srow['arrive_date']) == 0 ? '' : date('m/d/Y', $srow['arrive_date']));
                        $mdata['adresarrive'] = (intval($srow['arrive_date']) == 0 ? '' : date('M j', $srow['arrive_date']));
                        if (($fldname == 'item_qty' || $fldname == 'zip') && $res['shipcalc'] == 1) {
                            $mdata['is_calc'] = 1;
                            $shipcost = $srow['shipping_costs'];
                            $mdata['cost_view'] = $this->load->view('leadordernew/shiprates_view', ['address' => $srow['order_shipaddr_id'],'shipcosts' => $shipcost], TRUE);
                        }
                        if ($fldname == 'shipping_method') {
                            $mdata['shipping_cost_id'] = $res['shipcost_id'];
                            // $mdata['shiprate']=$res['shiprate'];
                        }
                        if ($fldname == 'country_id') {
                            $mdata['statereview'] = 1;
                            $states = $res['state_list'];
                            if (count($states) == 0) {
                                $mdata['stateview'] = '&nbsp;';
                            } else {
                                $stateoptions = array(
                                    // 'shipadr'=>$res['shipadr'],
                                    'address' => $srow,
                                    'states' => $res['state_list'],
                                    'edit' => 1,
                                );
                                $mdata['stateview'] = $this->load->view('leadordernew/shipaddres_states_view', $stateoptions, TRUE);
                            }
                        }
                        $mdata['taxview'] = $this->load->view('leadordernew/tax_data_view',['address' => $srow, 'edit' => 1], TRUE);
                        $mdata['taxdata'] = 1;
                        $mdata['save_view'] = checksaveview($shipping_address, $order_qty);
                        $mdata['viewadd'] = checknewshipaddres($shipping_address, $order_qty);
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function remove_multiship_address()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                usersession($ordersession, $leadorder);
                $shipsession=$postdata['shipsession'];
                $multishipping=usersession($shipsession);
                if (empty($multishipping)) {
                    $error=$this->restore_orderdata_error;
                } else {
                    $shipadr_id=ifset($postdata, 'shipadr', 0);
                    $error = 'Unknown shipping address';
                    if (!empty($shipadr_id)) {
                        $res=$this->leadorder_model->multiship_removeadres($multishipping, $shipadr_id, $shipsession);
                        $error=$res['msg'];
                        if ($res['result']==$this->success_result) {
                            $error = '';
                            $shipping_address=$res['shipping_address'];
                            $shipping=$multishipping['shipping'];
                            $order=$multishipping['order'];
                            $order_qty=$order['order_qty'];
                            $this->load->model('shipping_model');
                            $countries = $this->shipping_model->get_countries_list(['orderby' => 'sort']);
                            $mdata['shipcontent']=$this->template->build_shippadress_view($shipping_address, $shipping, $order_qty, $countries, 1);
                            $mdata['total_view']=$this->template->build_shiptotals_view($shipping_address, $order_qty);
                            $mdata['numaddress']=count($shipping_address).' Addresses';
                            $mdata['save_view']=checksaveview($shipping_address, $order_qty);
                            $mdata['viewadd'] = checknewshipaddres($shipping_address, $order_qty);
                        }
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }


    public function multiship_save()
    {
        if ($this->isAjax()) {
            $mdata = array();
            $error = '';
            $postdata = $this->input->post();
            $ordersession = (isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres = $this->_lockorder($leadorder);
                if ($locres['result'] == $this->error_result) {
                    $leadorder = usersession($ordersession, NULL);
                    $error = $locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                usersession($ordersession, $leadorder);
                $shipsession = $postdata['shipsession'];
                $multishipping = usersession($shipsession);
                if (empty($multishipping)) {
                    $error = $this->restore_orderdata_error;
                } else {
                    $res = $this->leadorder_model->multiship_save($multishipping, $leadorder, $ordersession, $shipsession);
                    $error = $res['msg'];
                    if ($res['result'] == $this->success_result) {
                        $error = '';
                        $this->load->model('shipping_model');
                        $this->load->model('shipping_model');
                        $countries = $this->shipping_model->get_countries_list(array('orderby' => 'sort'));
                        $leadorder = usersession($ordersession);
                        // Other
                        $shipping = $leadorder['shipping'];
                        $shipping_address = $leadorder['shipping_address'];
                        $order = $leadorder['order'];
                        $edit = 1;
                        // Prepare content
                        $rushview = '';
                        if (isset($shipping['out_rushlist']['rush']) && count($shipping['out_rushlist']['rush'])>0) {
                            $rushview = $this->load->view('leadordernew/rushlist_view', ['rushlists' => $shipping['out_rushlist']['rush']], TRUE);
                        }
                        $mdata['rushview'] = $rushview;

                        $shippingview = '';
                        $this->load->model('shipping_model');
                        if (count($shipping_address) == 1) {
                            $shipaddres = $shipping_address[0];
                            $country_id = $shipaddres['country_id'];
                            $states = $this->shipping_model->get_country_states($country_id);
                            $shipdocview = $this->load->view('leadordernew/shipdocs_data_view', ['shipdocs' => $leadorder['shipdocs'], 'edit' => 1], TRUE);
                            $taxview = $this->load->view('leadordernew/tax_data_view', ['address' => $shipaddres, 'edit' => 1], TRUE);
                            $shipoptions = [
                                'address' => $shipaddres,
                                'shipaddress' => $this->shipping_model->prepare_shipaddress($shipaddres),
                                'countries' => $countries,
                                'states' => $states,
                                'shipping' => $shipping,
                                'shipdocs' => $shipdocview,
                                'order' => $order,
                                'edit' => $edit,
                                'taxview' => $taxview,
                                'rushlists' => $shipping['out_rushlist']['rush'],
                                'rush_idx' => $leadorder['shipping']['rush_idx'],
                            ];
                            $shippingview = $this->load->view('leadordernew/shipaddres_single_view', $shipoptions, TRUE);
                        } else {
                            $shipoptions = [
                                'addresses' => $shipping_address,
                                'shipping' => $leadorder['shipping'],
                                'shipdocs' => $leadorder['shipdocs'],
                                'order' => $order,
                                'edit' => 1,
                            ];
                            $shippingview = $this->load->view('leadordernew/shipaddres_multiple_view', $shipoptions, TRUE);
                        }
                        $mdata['content'] = $shippingview;
                        // New
                        $mdata['order_revenue'] = MoneyOutput($order['revenue']);
                        $mdata['shipdate'] = $shipping['shipdate'];
                        $mdata['rush_price'] = $shipping['rush_price'];
                        $mdata['is_shipping'] = $order['is_shipping'];
                        $mdata['shipping'] = $order['shipping'];
                        $mdata['cntshipadrr'] = count($shipping_address);
                        $subtotal = $order['item_cost'] + $order['item_imprint'] + floatval($order['mischrg_val1']) + floatval($order['mischrg_val2']) - floatval($order['discount_val']);
                        $mdata['item_subtotal'] = MoneyOutput($subtotal);
                        // New Balance Due link
                        if ($order['brand']=='SR') {
                            $checkoutlink = $this->config->item('srcheckoutlink').$order['checkout_link'];
                        } else {
                            $checkoutlink = $this->config->item('btcheckoutlink').$order['checkout_link'];;
                        }
                        $mdata['total_due']=$this->load->view('leadordernew/balancedue_view', ['order' => $order, 'checkoutlink' => $checkoutlink], TRUE);
                        $mdata['tax'] = empty($order['tax']) ? '' : MoneyOutput($order['tax']);
                        $mdata['profitview'] = $this->_profit_data_view($order);
                        // Tracking
                        $shipstatus = $this->leadorder_model->_leadorderview_shipping_status($leadorder);
                        $mdata['tracking'] = $this->_prepare_tracking_content($leadorder['order_items'], $shipstatus, 1);
                        // Shipping dates
                        if ($this->USR_ROLE==$this->adminrole) {
                            $mdata['shipdata'] = (empty($shipping['shipdate']) ? '' : date('m/d/Y',$shipping['shipdate']));
                            $mdata['arrivedate'] = empty($shipping['arrive_date']) ? '' : date('m/d/Y', $shipping['arrive_date']);
                            $mdata['shipadmin'] = 1;
                        } else {
                            $mdata['shipdata'] = (empty($shipping['shipdate']) ? '' : date('m/d/y',$shipping['shipdate']));
                            $mdata['arrivedate'] = empty($shipping['arrive_date']) ? '' : date('m/d/y', $shipping['arrive_date']);
                            $mdata['shipadmin'] = 0;
                        }
                        if ($mdata['cntshipadrr']==1) {
                            $shipaddr = $leadorder['shipping_address'][0];
                            $mdata['shipdateaddr'] = (empty($shipping['shipdate']) ? '' : date('M j', $shipping['shipdate']));
                            $mdata['arrivdateaddr'] = empty($shipaddr['arrive_date']) ? $this->emptycontent : date('M j', $shipaddr['arrive_date']);
                        }
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function update_autoaddress()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $error = $this->restore_orderdata_error;

            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession','unkn');
            $leadorder=usersession($ordersession);
            if (!empty($leadorder)) {
                $res = $this->leadorder_model->update_autoaddress($postdata, $leadorder, $ordersession);
                $error = $res['msg'];
                if ($res['result']==$this->success_result) {
                    $this->load->model('shipping_model');
                    $error = '';
                    $address = $res['address'];
                    $address_full = $res['address_full'];
                    $mdata['address_1'] = $address['address_1'];
                    $mdata['country'] = $address['country'];
                    $mdata['city'] = $address['city'];
                    $mdata['zip'] = $address['zip'];
                    if (!empty($address['state'])) {
                        $states = $res['states'];
                        if ($postdata['address_type']=='billing') {
                            $mdata['bilstate'] = 1;
                            $options = [
                                'states' => $states,
                                'billing' => $address_full,
                                'edit' => 1,
                            ];
                            $mdata['stateview'] = $this->load->view('leadordernew/billing_states_view', $options, TRUE);
                        } else {
                            $mdata['shipstate'] = 1;
                            $options = [
                                'states' => $states,
                                'address' => $res['shipping_address'],
                                'edit' => 1,
                            ];
                            $mdata['stateview'] = $this->load->view('leadordernew/shipaddres_states_view', $options, TRUE);
                        }
                    } else {
                        if ($postdata['address_type']=='billing') {
                            $mdata['bilstate'] = 0;
                        } else {
                            $mdata['shipstate'] = 0;
                        }
                    }
                    if ($postdata['address_type']=='billing') {
                        $mdata['addresscopy'] = $this->shipping_model->prepare_billaddress($address_full);
                    } else {
                        $mdata['addresscopy'] = $this->shipping_model->prepare_shipaddress($address_full);
                    }
                    $mdata['shipcount'] = $res['shipcount'];
                    if ($res['shipcount']==$this->success_result) {
                        // Change Shipping cost, total, tax
                        $leadorder = usersession($ordersession);
                        $order = $leadorder['order'];
                        $shipping = $leadorder['shipping'];
                        $shipping_address = $leadorder['shipping_address'];
                        $mdata['order_revenue'] = MoneyOutput($order['revenue']);
                        $mdata['shipdate'] = $shipping['shipdate'];
                        $mdata['rush_price'] = $shipping['rush_price'];
                        $mdata['is_shipping'] = $order['is_shipping'];
                        $mdata['shipping'] = $order['shipping'];
                        $mdata['cntshipadrr'] = count($shipping_address);
                        $subtotal = $order['item_cost'] + $order['item_imprint'] + floatval($order['mischrg_val1']) + floatval($order['mischrg_val2']) - floatval($order['discount_val']);
                        $mdata['item_subtotal'] = MoneyOutput($subtotal);
                        $mdata['ordersystem'] = $leadorder['order_system'];
                        $mdata['balanceopen'] = 1;
                        if ($order['brand']=='SR') {
                            $checkoutlink = $this->config->item('srcheckoutlink').$order['checkout_link'];
                        } else {
                            $checkoutlink = $this->config->item('btcheckoutlink').$order['checkout_link'];;
                        }
                        $mdata['total_due']=$this->load->view('leadordernew/balancedue_view', ['order' => $order, 'checkoutlink' => $checkoutlink], TRUE);
                        $mdata['tax'] = MoneyOutput($order['tax']);
                        $mdata['profit_content'] = $this->_profit_data_view($order);
                        // shipdates_content
                        $mdata['viewrates'] = 0;
                        if ($mdata['cntshipadrr'] == 1) {
                            $shipcost = $shipping_address[0]['shipping_costs'];
//                            $costoptions = array(
//                                'shipadr' => $postdata['shipadr'],
//                                'shipcost' => $shipcost,
//                            );
//                            $mdata['shipcost'] = $this->load->view('leadorderdetails/ship_cost_edit', $costoptions, TRUE);
                            if (count($shipcost)>0) {
                                $costoptions = [
                                    'address' => $postdata['shipadr'],
                                    'shipcosts' => $shipcost,
                                ];
                                $mdata['shipcost'] = $this->load->view('leadordernew/shiprates_view', $costoptions, TRUE);
                                $mdata['viewrates'] = 1;
                            }
                            // Tax View
                            $shipaddr = $shipping_address[0];
                            $taxoptions = [
                                'address' => $shipaddr,
                                'edit' => 1,
                            ];
                            $mdata['taxview'] = $this->load->view('leadordernew/tax_data_view', $taxoptions, TRUE);
                            $mdata['adrshipdate'] = (empty($shipping['shipdate']) ? $this->emptycontent : date('M j', $shipping['shipdate']));
                            $mdata['adrarivedate'] = (empty($shipping['arrive_date']) ? $this->emptycontent : date('M j', $shipping['arrive_date']));
                        }
//                        $dateoptions = array(
//                            'edit' => 1,
//                            'shipping' => $shipping,
//                            'user_role' => $this->USR_ROLE,
//                        );
//                        $mdata['shipdates_content'] = $this->load->view('leadorderdetails/shipping_dates_edit', $dateoptions, TRUE);
                        if ($this->USR_ROLE == $this->adminrole) {
                            $mdata['shipadmin'] = 1;
                            $mdata['ordshipdate'] = (empty($shipping['shipdate']) ? $this->emptycontent : date('m/d/Y', $shipping['shipdate']));
                            $mdata['ordarivedate'] = (empty($shipping['arrive_date']) ? $this->emptycontent : date('m/d/Y', $shipping['arrive_date']));
                        } else {
                            $mdata['shipadmin'] = 0;
                            $mdata['ordshipdate'] = (empty($shipping['shipdate']) ? $this->emptycontent : date('m/d/y', $shipping['shipdate']));
                            $mdata['ordarivedate'] = (empty($shipping['arrive_date']) ? $this->emptycontent : date('m/d/y', $shipping['arrive_date']));
                        }
                    }
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function shipdocremove()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $error = $this->restore_orderdata_error;
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (!empty($leadorder)) {
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $shipdoc = ifset($postdata,'shipdoc', 0);
                if (!empty($shipdoc)) {
                    $res = $this->leadorder_model->shipdocremove($shipdoc, $leadorder, $ordersession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                        $mdata['content'] = $this->load->view('leadordernew/shipdocs_data_view', ['shipdocs' => $res['shipdocs'], 'edit' => 1], TRUE);
                        $mdata['numdocs'] = count($res['shipdocs']);
                    }
                }
            }
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }
    // Prepare Extend time form
    public function extend_edittime() {
        if ($this->isAjax()) {
            // Extend Edit Time
            $postdata = $this->input->post();
            $ordersession=ifset($postdata, 'ordersession','defsession');
            $leadorder=usersession($ordersession);
            $mdata=[];
            $error = $this->restore_orderdata_error;
            if (!empty($leadorder)) {
                $mdata['content']=$this->load->view('leadorderdetails/extent_edittime_view', array(),TRUE);
                $error = '';
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    // Extend Order Edit time
    public function extendtime_order() {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata=$this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                $error=$locres['msg'];
                if ($locres['result']==$this->error_result) {
                    usersession($ordersession, NULL);
                    $this->ajaxResponse($mdata, $error);
                } else {
                    $error = '';
                    // Calc new period for lock
                    $mdata['loctime'] = $this->_leadorder_locktime();
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }


    public function saveshipdocload()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $error = $this->restore_orderdata_error;
            $postdata = $this->input->post();
            $ordersession = ifset($postdata,'ordersession','unkn');
            $leadorder=usersession($ordersession);
            if (!empty($ordersession)) {
                $doclink = ifset($postdata, 'doclink','');
                $docsource = ifset($postdata, 'docsource', '');
                $error = 'Some parameters empty';
                if (!empty($doclink) && !empty($docsource)) {
                    $res = $this->leadorder_model->saveshipdocload($doclink, $docsource, $leadorder, $ordersession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                        $mdata['content'] = $this->load->view('leadordernew/shipdocs_data_view', ['shipdocs' => $res['shipdocs'], 'edit' => 1], TRUE);
                        $mdata['numdocs'] = count($res['shipdocs']);
                    }
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Billing address
    public function change_billing_address()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $fldname = $postdata['fldname'];
                $newval = $postdata['newval'];
                $res=$this->leadorder_model->change_billing_address($leadorder, $fldname, $newval, $ordersession);
                $error = $res['msg'];
                if (isset($res['old_value'])) {
                    $mdata['old_value']=$res['old_value'];
                }
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $mdata['statesnew'] = 0;
                    $this->load->model('shipping_model');
                    if ($fldname=='country_id') {
                        $states = $res['states'];
                        $mdata['statesnew'] = 1;
                        $mdata['out_country'] = $res['out_country'];
                        if (empty($states)) {
                            $mdata['stateview'] = '&nbsp;';
                        } else {
                            $stateopt = array(
                                'states' => $states,
                                'billing' => $res['addressfull'],
                                'edit' => 1,
                            );
                            $mdata['stateview'] = $this->load->view('leadordernew/billing_states_view', $stateopt, TRUE);
                        }
                    }
                    $mdata['addresscopy'] = $this->shipping_model->prepare_billaddress($res['addressfull']);
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function artlocation_add()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $art_type = $postdata['loctype'];
                $artwork=$leadorder['artwork'];
                $mdata['artwork'] = $artwork;
                if ($art_type=='Logo' || $art_type=='Reference') {
                    $error = '';
                    $title = ($art_type=='Logo') ? 'New Logo Location' : 'New Reference Location';
                    $mdata['content'] = $this->load->view('leadordernew/upload_artlogo_view', ['artwork_id'=>$artwork['artwork_id'], 'title' => $title] ,TRUE);
                } elseif ($art_type=='Text') {
                    $data=array(
                        'usertext'=>'',
                        'art_type'=>'Text',
                    );
                    $this->load->model('artlead_model');
                    $res=$this->artlead_model->add_location($leadorder, $data, $art_type, $ordersession);
                    $error=$res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                        $artlocations = $res['artlocations'];
                        $locat_view = '';
                        foreach ($artlocations as $artlocation) {
                            $locat_view.='<div class="artapprvl_artbox edit">';
                            if ($artlocation['art_type']=='Logo') {
                                $locat_view.=$this->load->view('leadordernew/artlocation_logo_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                            } elseif ($artlocation['art_type']=='Text') {
                                $locat_view.=$this->load->view('leadordernew/artlocation_text_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                            } elseif ($artlocation['art_type']=='Repeat') {
                                $locat_view.=$this->load->view('leadordernew/artlocation_repeat_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                            } else {
                                $locat_view.=$this->load->view('leadordernew/artlocation_reference_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                            }
                            $locat_view.='</div>';
                        }
                        $mdata['content'] = $locat_view;
                    }
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function artlocation_change_parametr()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = (isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres = $this->_lockorder($leadorder);
                if ($locres['result'] == $this->error_result) {
                    $leadorder = usersession($ordersession, NULL);
                    $error = $locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $location = $postdata['artloc'];
                $fldanme = $postdata['fldname'];
                $newval = $postdata['newval'];
                $this->load->model('artlead_model');
                $res = $this->artlead_model->change_location($leadorder, $location, $fldanme, $newval, $ordersession);
                $error = $res['msg'];
                if ($res['result'] == $this->success_result) {
                    $error = '';
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function artlocation_customtextview()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $postdata = $this->input->post();
            $ordersession = (isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $artwork_art_id=$postdata['artloc'];
                $fldanme = $postdata['fldname'];
                $this->load->model('artlead_model');
                $res = $this->artlead_model->show_artlocation($leadorder, $artwork_art_id, $ordersession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $location=$res['location'];
                    if ($fldanme=='customer_text') {
                        $mdata['content']=$this->load->view('leadordernew/newarttext_view', ['artwork_id'=>$artwork_art_id,'usrtxt'=>$location['customer_text'],'title'=>'Enter Customer Text'],TRUE);
                    } elseif ($fldanme=='redraw_message') {
                        $mdata['content']=$this->load->view('leadordernew/newarttext_view', ['artwork_id'=>$artwork_art_id,'usrtxt'=>$location['redraw_message'],'title'=>'Enter Redraw Message'],TRUE);
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function artlocation_fontselect()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }

                // $artwork_art_id=$this->input->post('artloc');
                $this->load->model('artwork_model');
                $fonts_popular=$this->artwork_model->get_fonts(array('is_popular'=>1));
                $fonts_other=$this->artwork_model->get_fonts(array('is_popular'=>0));
                if (count($fonts_popular)+count($fonts_other)==0) {
                    $error='Empty list of fonts';
                } else {
                    $mdata['content']=$this->load->view('artpage/font_select_view',array('fonts_popular'=>$fonts_popular,'fonts_other'=>$fonts_other),TRUE);
                }
            }
            // Calc new period for lock
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function artlocation_rdnotesave()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }

                $postdata=$this->input->post();
                $artwork_art_id=$postdata['artloc'];
                if (isset($postdata['fldname'])) {
                    $field=$postdata['fldname'];
                    $newval=$postdata['message'];
                } else {
                    $field='redraw_message';
                    $newval=$this->input->post('redraw_message');
                }
                $this->load->model('artlead_model');
                $res=$this->artlead_model->change_location($leadorder, $artwork_art_id, $field, $newval, $ordersession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $leadorder = usersession($ordersession);
                    $artlocations = $leadorder['artlocations'];
                    $locat_view = '';
                    foreach ($artlocations as $artlocation) {
                        $locat_view.='<div class="artapprvl_artbox edit">';
                        if ($artlocation['art_type']=='Logo') {
                            $locat_view.=$this->load->view('leadordernew/artlocation_logo_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                        } elseif ($artlocation['art_type']=='Text') {
                            $locat_view.=$this->load->view('leadordernew/artlocation_text_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                        } elseif ($artlocation['art_type']=='Repeat') {
                            $locat_view.=$this->load->view('leadordernew/artlocation_repeat_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                        } else {
                            $locat_view.=$this->load->view('leadordernew/artlocation_reference_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                        }
                        $locat_view.='</div>';
                    }
                    $mdata['content'] = $locat_view;
                }
            }
            // Calc new period for lock
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function artnewlocation_save()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $data=$this->input->post();
                $loctype=$data['loctype'];
                $this->load->model('artlead_model');

                $res=$this->artlead_model->add_location($leadorder, $data, $loctype, $ordersession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $artlocations = $res['artlocations'];
                    $locat_view='';
                    foreach ($artlocations as $artlocation) {
                        $locat_view.='<div class="artapprvl_artbox edit">';
                        if ($artlocation['art_type']=='Logo') {
                            $locat_view.=$this->load->view('leadordernew/artlocation_logo_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                        } elseif ($artlocation['art_type']=='Text') {
                            $locat_view.=$this->load->view('leadordernew/artlocation_text_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                        } elseif ($artlocation['art_type']=='Repeat') {
                            $locat_view.=$this->load->view('leadordernew/artlocation_repeat_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                        } else {
                            $locat_view.=$this->load->view('leadordernew/artlocation_reference_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                        }
                        $locat_view.='</div>';
                    }
                    $mdata['content']=$locat_view;
                }
                $mdata['loctime']=$this->_leadorder_locktime();
                $this->ajaxResponse($mdata, $error);
            }
        }
        show_404();
    }

    public function artlocation_remove()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession','unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $this->load->model('artlead_model');
                $artwork_art_id = $postdata['artloc'];
                $res = $this->artlead_model->remove_location($leadorder, $artwork_art_id, $ordersession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $artlocations = $res['artlocations'];
                    $locat_view='';
                    foreach ($artlocations as $artlocation) {
                        $locat_view.='<div class="artapprvl_artbox edit">';
                        if ($artlocation['art_type']=='Logo') {
                            $locat_view.=$this->load->view('leadordernew/artlocation_logo_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                        } elseif ($artlocation['art_type']=='Text') {
                            $locat_view.=$this->load->view('leadordernew/artlocation_text_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                        } elseif ($artlocation['art_type']=='Repeat') {
                            $locat_view.=$this->load->view('leadordernew/artlocation_repeat_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                        } else {
                            $locat_view.=$this->load->view('leadordernew/artlocation_reference_view', ['artlocation' => $artlocation, 'edit' => 1],TRUE);
                        }
                        $locat_view.='</div>';
                    }
                    $mdata['content']=$locat_view;
                }
            }
            // Calc new period for lock
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Prepare Proof docs uploader
    public function artdocsupload_prepare()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession','unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $artwork = $leadorder['artwork'];
                usersession($ordersession, $leadorder);
                $newdocsess = 'docupload'.uniq_link(12);
                usersession($newdocsess, [
                    'artwork' => $artwork['artwork_id'],
                    'arttype' => $postdata['arttype'],
                    'docs' => [],
                ]);
                $error='';
                $title = '';
                if ($postdata['arttype']=='proofdocs') {
                    $title = 'Add New Proof Document';
                } elseif ($postdata['arttype']=='claymodels') {
                    $title = 'Add New Clay Model';
                } elseif ($postdata['arttype']=='previewpics') {
                    $title = 'Add New Preview Pictures';
                }
                $mdata['content'] = $this->load->view('leadordernew/artdocs_upload_view',['title' => $title, 'artwork' => $artwork['artwork_id'],'session' => $newdocsess], TRUE);
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function saveproofdocpreload()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession','unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                usersession($ordersession, $leadorder);
                $docsession = ifset($postdata, 'docsession', 'unkn');
                $docdata = usersession($docsession);
                if (empty($docdata)) {
                    $error=$this->restore_orderdata_error;
                } else {
                    $proofdoc=$postdata['proofdoc'];
                    $sourcename = $postdata['sourcename'];
                    $res = $this->leadorder_model->saveproofdocpreload($docdata, $sourcename, $proofdoc, $docsession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                        $docs = $res['docs'];
                        $arttype = $res['arttype'];
                        if ($arttype=='proofdocs') {
                            $title = 'Assign New Proof Document';
                        } elseif ($arttype=='claymodels') {
                            $title = 'Assign New Clay Model';
                        } elseif ($arttype=='previewpics') {
                            $title = 'Assign New Preview Pictures';
                        }
                        $mdata['content'] = $this->load->view('leadordernew/artdocs_preupload_view',['title' => $title, 'docs' => $docs,'session' => $docsession], TRUE);
                    }
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function sortdocupload()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession','unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                usersession($ordersession, $leadorder);
                $docsession = ifset($postdata, 'docsession', 'unkn');
                $docdata = usersession($docsession);
                if (empty($docdata)) {
                    $error=$this->restore_orderdata_error;
                } else {
                    $doc_id = $postdata['doc_id'];
                    $doc_option = $postdata['doc_option'];
                    $res = $this->leadorder_model->sortdocupload($docdata, $doc_id, $doc_option, $docsession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                    }
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function saveartdocpreload()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession','unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                usersession($ordersession, $leadorder);
                $docsession = ifset($postdata, 'docsession', 'unkn');
                $docdata = usersession($docsession);
                if (empty($docdata)) {
                    $error=$this->restore_orderdata_error;
                } else {
                    $res = $this->leadorder_model->saveartdocpreload($docdata, $ordersession, $docsession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                        $leadorder = usersession($ordersession);
                        $mdata['arttype'] = $res['arttype'];
                        if ($res['arttype']=='proofdocs') {
                            $artproofs = $leadorder['artproofs'];
                            $artwork = $leadorder['artwork'];
                            $options = [
                                'proofs' => $artproofs,
                                'artwork' => $artwork['artwork_id'],
                                'edit' => 1,
                            ];
                            $mdata['content'] = $this->load->view('leadordernew/proofdocs_list_view', $options, TRUE);
                        } elseif ($res['arttype']=='claymodels') {
                            $claydocs = $leadorder['claydocs'];
                            $artwork = $leadorder['artwork'];
                            $artwork_id = $artwork['artwork_id'];
                            $mdata['content']=$this->load->view('leadordernew/claydocs_view', ['claydocs' => $claydocs['options'], 'artwork' => $artwork_id, 'edit' => 1], TRUE);
                        } elseif ($res['arttype']=='previewpics') {
                            $previews=$leadorder['previewdocs'];
                            $artwork = $leadorder['artwork'];
                            $artwork_id = $artwork['artwork_id'];
                            $mdata['content'] = $this->load->view('leadordernew/previewdocs_view', ['previews' => $previews['options'], 'artwork' => $artwork_id, 'edit' => 1], TRUE);
                        }
                    }
                }
            }
            $mdata['loctime']=$this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Save Proof docs
    public function saveproofdocload()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $this->load->model('artlead_model');
                $res=$this->artlead_model->save_newartproofdocs($leadorder, $postdata, $ordersession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $leadorder = usersession($ordersession);
                    $artproofs = $leadorder['artproofs'];
                    $artwork = $leadorder['artwork'];
                    $options = [
                        'proofs' => $artproofs,
                        'artwork' => $artwork['artwork_id'],
                        'edit' => 1,
                    ];
                    $mdata['content'] = $this->load->view('leadordernew/proofdocs_list_view', $options, TRUE);
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function removeprofdoc()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $this->load->model('artlead_model');
                $res = $this->artlead_model->remove_newproofdocs($leadorder, $postdata, $ordersession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $leadorder = usersession($ordersession);
                    $artproofs = $leadorder['artproofs'];
                    $artwork = $leadorder['artwork'];
                    $options = [
                        'artwork' => $artwork['artwork_id'],
                        'edit' => 1,
                    ];
                    if ($artproofs['historical']==0) {
                        $options['proofs'] = $artproofs;
                        $mdata['content'] = $this->load->view('leadordernew/proofdocs_list_view', $options, TRUE);
                    } else {
                        $options['proofs'] = $artproofs['proofs'];
                        $mdata['content'] = $this->load->view('leadordernew/proofdocs_historical_view', $options, TRUE);
                    }
                }
            }
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Approve / redo section
    public function profdocapprove()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $this->load->model('artlead_model');
                $res = $this->artlead_model->newproofdocs_approve($leadorder, $postdata, $ordersession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $mdata['approved'] = $postdata['newapprov'];
                    $heads = $res['heads'];
                    $mdata['headclass'] = $heads['class'];
                    if (empty($heads['apprtime'])) {
                        $mdata['content'] = '<span>'.$heads['status'].'</span>';
                    } else {
                        $content = '<span class="artproofapprvl_icon"><img src="/img/leadorder/tick-black.svg"></span>';
                        $content.='<span>'.$heads['status'].'</span>';
                        $content.='<div class="artproofapprvl_days">'.$heads['apprtime'].'</div>';
                        $mdata['content'] = $content;
                    }
                    if (isset($postdata['section'])) {
                        $mdata['section'] = $postdata['section'];
                    }
                }
            }
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function profdocsopen()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $this->load->model('artlead_model');
                $res = $this->artlead_model->profdocsopen($leadorder, $postdata, $ordersession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $mdata['docs'] = $res['docs'];
                }
            }
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function prepare_profdocemail()
    {
        if ($this->isAjax()) {
            $mdata = array();
            $template = $this->ART_PROOF;
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres = $this->_lockorder($leadorder);
                if ($locres['result'] == $this->error_result) {
                    $leadorder = usersession($ordersession, NULL);
                    $error = $locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $brand = $leadorder['order']['brand'];
                if ($brand == 'SR') {
                    $template = 'SR ' . $template;
                } else {
                    $template = 'SB ' . $template;
                }
                $this->load->model('artlead_model');
                $res = $this->artlead_model->prepare_newproofdocapproveemail($leadorder, $template, $this->USR_ID, $ordersession);
                $error = $res['msg'];
                if ($res['result'] == $this->success_result) {
                    $error = '';
                    $order = $leadorder['order'];
                    if ($order['brand'] == 'SR') {
                        $artemail = $this->config->item('art_srdept_email');
                    } else {
                        $artemail = $this->config->item('art_dept_email');
                    }
                    $options = array(
                        'artwork_id' => $res['artwork_id'],
                        'from' => $artemail,
                        'tomail' => $res['customer_email'],
                        'subject' => $res['subject'],
                        'message' => $res['message'],
                    );
                    $mdata['content'] = $this->load->view('artpage/approve_email_view', $options, TRUE);
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Send email
    public function sendproofs()
    {
        if ($this->isAjax()) {
            $mdata = array();
            $data = $this->input->post();
            $mdata['post'] = $data;
            $ordersession= ifset($data, 'ordersession', 'unkn');
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $this->load->model('artlead_model');
                $res = $this->artlead_model->send_newartproofmail($data, $leadorder, $this->USR_ID, $ordersession);
                $error = $res['msg'];
                if ($res['result'] == $this->success_result) {
                    /* Build new content for proofs */
                    $error = '';
                    $proofs= $res['outproof'];
                    $mdata['content'] = $this->load->view('leadordernew/proofdocs_list_view', ['proofs' => $proofs, 'artwork' => $res['artwork'], 'edit' => 1], TRUE);
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Upload Clay Model
    public function saveclaydocupload()
    {
        if ($this->isAjax()) {
            $mdata=[];
            $postdata=$this->input->post();
            $ordersession = ifset($postdata, 'ordersession','unkn');
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $this->load->model('artlead_model');
                $res=$this->artlead_model->save_newartclaydocs($leadorder, $postdata, $ordersession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $leadorder = usersession($ordersession);
                    $claydocs = $leadorder['claydocs'];
                    $artwork = $leadorder['artwork'];
                    $artwork_id = $artwork['artwork_id'];
                    $mdata['content']=$this->load->view('leadordernew/claydocs_view', ['claydocs' => $claydocs['options'], 'artwork' => $artwork_id, 'edit' => 1], TRUE);
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function artclay_remove()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession','unkn');
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                $this->load->model('artlead_model');
                $res=$this->artlead_model->remove_newclaydocs($leadorder, $postdata, $ordersession);
                $error = $res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $leadorder = usersession($ordersession);
                    $claydocs = $leadorder['claydocs'];
                    $artwork = $leadorder['artwork'];
                    $artwork_id = $artwork['artwork_id'];
                    $historical = $claydocs['historical'];
                    if ($historical==0) {
                        $mdata['content'] = $this->load->view('leadordernew/claydocs_view', ['claydocs' => $claydocs['options'], 'artwork' => $artwork_id, 'edit' => 1], TRUE);
                    } else {
                        $mdata['content'] = $this->load->view('leadordernew/claydocs_history_view', ['claydocs' => $claydocs['clays'], 'artwork' => $artwork_id, 'edit' => 1], TRUE);
                    }
                }
                $mdata['loctime'] = $this->_leadorder_locktime();
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function artclay_approve()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession','unkn');
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                $this->load->model('artlead_model');
                $res=$this->artlead_model->approve_newclaydocs($leadorder, $postdata, $ordersession);
                $error = $res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                }
            }
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function savepreviewupload()
    {
        if ($this->isAjax()) {
            $mdata=[];
            $postdata=$this->input->post();
            $ordersession = ifset($postdata, 'ordersession','unkn');
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $this->load->model('artlead_model');
                $res=$this->artlead_model->save_newpreviewdocs($leadorder, $postdata , $ordersession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $leadorder = usersession($ordersession);
                    $previews=$leadorder['previewdocs'];
                    $artwork = $leadorder['artwork'];
                    $artwork_id = $artwork['artwork_id'];
                    $mdata['content'] = $this->load->view('leadordernew/previewdocs_view', ['previews' => $previews['options'], 'artwork' => $artwork_id, 'edit' => 1], TRUE);
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function artpreview_remove()
    {
        if ($this->isAjax()) {
            $mdata=[];
            $postdata=$this->input->post();
            $ordersession = ifset($postdata, 'ordersession','unkn');
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $this->load->model('artlead_model');
                $res=$this->artlead_model->remove_newpreviewdocs($leadorder, $postdata, $ordersession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $leadorder = usersession($ordersession);
                    $previews=$leadorder['previewdocs'];
                    $artwork = $leadorder['artwork'];
                    $artwork_id = $artwork['artwork_id'];
                    if ($previews['historical']==1) {
                        $previewdats = $previews['previews'];
                        $mdata['content'] = $this->load->view('leadordernew/previewdocs_history_view', ['previews' => $previewdats, 'artwork' => $artwork_id, 'edit' => 1], TRUE);
                    } else {
                        $mdata['content'] = $this->load->view('leadordernew/previewdocs_view', ['previews' => $previews['options'], 'artwork' => $artwork_id, 'edit' => 1], TRUE);
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function artpreview_approve()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = ifset($postdata, 'ordersession','unkn');
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                $this->load->model('artlead_model');
                $res=$this->artlead_model->approve_newpreviews($leadorder, $postdata, $ordersession);
                $error = $res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                }
            }
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function show_charge_attempts()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $error='Empty Order #';
            $order_id=$this->input->post('order_id');
            if (!empty($order_id)) {
                $this->load->model('leadorder_model');
                $res=$this->leadorder_model->get_charges_attempts($order_id);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $options=array(
                        'data'=>$res['data'],
                    );
                    $mdata['content']=$this->load->view('leadordernew/charge_attempts_log', $options, TRUE);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function add_leadorder_charge()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }

                $res=$this->leadorder_model->add_chargedata($leadorder, $ordersession);
                if ($res['result']==$this->error_result) {
                    $error=$res['msg'];
                } else {
                    $leadorder = usersession($ordersession);
                    $order = $leadorder['order'];
                    $order_id=$order['order_id'];
                    $charges=$leadorder['charges'];
                    $user = usersession('usr_data');
                    $options=array(
                        'charges'=>$charges,
                        'order_id'=>$order_id,
                        'payment_user' => $this->USER_PAYMENT,
                        'financeview' => $user['finuser'],
                        'edit' => 1,
                    );
                    $mdata['content']=$this->load->view('leadordernew/payment_charges_view',$options,TRUE);
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function change_leadorder_charges()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata=$this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                if (!isset($postdata['fldname']) || !isset($postdata['newval']) || !isset($postdata['charge'])) {
                    $error='Changes parameter is not full';
                } else {
                    $order_payment_id=$postdata['charge'];
                    $fldname=$postdata['fldname'];
                    $newval=$postdata['newval'];
                    $mdata['fldname']=$fldname;
                    $mdata['charge']=$order_payment_id;
                    $res=$this->leadorder_model->change_chargedata($leadorder, $order_payment_id, $fldname, $newval,$ordersession);
                    $error=$res['msg'];
                    if (isset($res['oldval'])) {
                        $mdata['oldval']=$res['oldval'];
                    }
                    if ($res['result']==$this->success_result) {
                        $error='';
                        $leadorder=usersession($ordersession);
                        if ($fldname=='cardnum') {
                            $mdata['cardnum']=$res['charge']['cardnum'];
                        }
                        $mdata['hidelock'] = 0;
                        if ($fldname=='cardnum' || $fldname=='cardcode') {
                            $mdata['hidelock'] = 1;
                        }
                        $order=$leadorder['order'];
                        $shipping=$leadorder['shipping'];
                        $shipping_address=$leadorder['shipping_address'];
                        $mdata['shipdate']=$shipping['shipdate'];
                        $mdata['rush_price']=$shipping['rush_price'];
                        $mdata['is_shipping']=$order['is_shipping'];
                        $mdata['shipping']=$order['shipping'];
                        $mdata['cntshipadrr']=count($shipping_address);
                        $subtotal=$order['item_cost']+$order['item_imprint']+floatval($order['mischrg_val1'])+floatval($order['mischrg_val2'])-floatval($order['discount_val']);
                        $mdata['item_subtotal']=MoneyOutput($subtotal);
                        $total_due=$order['revenue']-$order['payment_total'];
                        $dueoptions=array(
                            'totaldue'=>$total_due,
                        );
                        if ($order['brand']=='SR') {
                            $dueoptions['checkoutlink']=$this->config->item('srcheckoutlink').$order['checkout_link'];
                        } else {
                            $dueoptions['checkoutlink']=$this->config->item('btcheckoutlink').$order['checkout_link'];;
                        }
                        if ($total_due==0 && $order['payment_total']>0) {
                            $dueoptions['class']='closed';
                        } else {
                            $dueoptions['class']='open';
                            if ($total_due<0) {
                                $dueoptions['class']='overflow';
                            }
                        }
                        $mdata['total_due']=$this->load->view('leadorderdetails/totaldue_data_view', $dueoptions, TRUE);
                        $mdata['tax']=MoneyOutput($order['tax']);
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function paymentadd()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $newpay=array(
                    'type'=>'payment',
                    'replica'=>$this->USER_REPLICA,
                    'date'=> time(),
                    'paytype'=>'',
                    'paynum'=>'',
                    'amount'=>0,
                );
                usersession('newpayment', $newpay);
                $mdata['content']=$this->load->view('leadordernew/newpayment_view', $newpay, TRUE);
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function payment_edit()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $payment=usersession('newpayment');
                if (empty($payment)) {
                    $error = $this->restore_orderdata_error;
                } else {
                    $postdata=$this->input->post();
                    $res=$this->leadorder_model->payment_edit($payment, $postdata);
                    if ($res['result']==$this->error_result) {
                        $error=$res['msg'];
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    // Unlock Payment details
    public function unlockpayparams()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $error = $this->restore_orderdata_error;
            $postdata = $this->input->post();
            $ordersession = (isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder = usersession($ordersession);
            if (!empty($leadorder)) {
                $res = $this->leadorder_model->unlock_payment_content($leadorder, $postdata, $ordersession);
                $error = $res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $mdata['cardnum'] = $res['cardnum'];
                    $mdata['cardcode'] = $res['cardcode'];
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function leadorder_paycharge()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $postdata = $this->input->post();
            $ordersession = (isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }
                $order_payment_id = $postdata['order_payment_id'];
                $payres=$this->leadorder_model->leadorder_paycharge($leadorder, $order_payment_id, $this->USR_ID, $ordersession);
                $error = $payres['msg'];
                if ($payres['result']==$this->success_result) {
                    $leadorder=usersession($ordersession);
                    $callpage = $postdata['callpage'];
                    $brand = $postdata['brand'];
                    $saveres = $this->leadorder_model->save_order($leadorder, $this->USR_ID, $ordersession);
                    $error = $saveres['msg'];
                    if ($saveres['result']==$this->success_result) {
                        $order = $saveres['order_id'];
                        $res=$this->leadorder_model->get_leadorder($order, $this->USR_ID, $brand);
                        $error = $res['msg'];
                        if ($res['result']==$this->success_result) {
                            $error = '';
                            // Add items list
                            $this->load->model('orders_model');
                            $dboptions=array(
                                'exclude'=>array(-4, -5, -2),
                                'brand' => ($brand=='SR') ? 'SR' : 'BT',
                            );
                            $res['itemslist']=$this->orders_model->get_item_list($dboptions);
                            // Temporary
                            $artwork_id = $res['artwork']['artwork_id'];
                            // Get new proofs
                            $this->load->model('artwork_model');
                            $proofdat = $this->artwork_model->get_artwork_proofnew($artwork_id);
                            $res['proofdocs'] = $proofdat;
                            $this->load->model('artlead_model');
                            // Previews
                            $prevdat = $this->artlead_model->get_previewsnew($artwork_id);
                            $res['previewdocs'] = $prevdat;
                            // Clay models
                            $claydat = $this->artlead_model->get_claymodelsnew($artwork_id);
                            $res['claydocs'] = $claydat;
                            // End Temporary
                            // $mdata['cancelorder'] = 0;
                            $mdata['cancelorder'] = $res['order']['is_canceled'];
                            $leadsession='leadorder'.uniq_link(15);
                            // Generate new session
                            $options = [];
                            $options['current_page'] = $callpage;
                            $options['leadsession'] = $leadsession;
                            $options['mapuse'] = empty($this->config->item('google_map_key')) ? 0 : 1;
                            $orddata=$res['order'];
                            $edit = 1;
                            $head_options = [
                                // 'order_head' => $this->load->view('leadorderdetails/head_order_view', $orddata,TRUE),
                                'callpage' => $callpage,
                                'leadsession' => $leadsession,
                                'prvorder' => 0,
                                'nxtorder' => 0,
                                'order_id' => $orddata['order_id'],
                                'brand' => $brand,
                                'customer' => $orddata['customer_name'],
                                'order_num' => $orddata['order_num'],
                                'order_date' => $orddata['order_date'],
                                'order_confirm' => $orddata['order_confirmation'],
                                'edit' => $edit,
                            ];
                            $engade_res=$this->engaded_model->check_engade(array('entity'=>'ts_orders','entity_id'=>$order));
                            $res['unlocked']=$engade_res['result'];
                            $lockoptions=array(
                                'entity'=>'ts_orders',
                                'entity_id'=>$order,
                                'user_id'=>$this->USR_ID,
                            );
                            $chklock=$this->engaded_model->check_engade($lockoptions);
                            if ($chklock==$this->error_result) {
                                $error='Order was locked for edit by other user. Try later';
                                $this->ajaxResponse($mdata, $error);
                            }
                            $locking=$this->engaded_model->lockentityrec($lockoptions);
                            // $res['locrecid']=$locking;
                            $head_options['unlocked']=$engade_res['result'];
                            if ($this->input->ip_address()=='127.0.0.1') {
                                $head_options['timeout']=(time()+$this->config->item('loctimeout_local'))*1000;
                            } else {
                                $head_options['timeout']=(time()+$this->config->item('loctimeout'))*1000;
                            }
                            $head_options['mapuse'] = empty($this->config->item('google_map_key')) ? 0 : 1;
                            $header = $this->load->view('leadordernew/header_view', $head_options, true);
                            $mdata['cancelorder'] = $orddata['is_canceled'];
                            $data=$this->template->_prepare_newleadorder_view($res, $this->USR_ID, $this->USR_ROLE, $this->USER_PAYMENT,$edit);
                            $data['header'] = $header;
                            $content = $this->load->view('leadordernew/page_view', $data, true);
                            $mdata['content'] = $content;
                            if ($res['order_system_type']=='old') {
                                $leadorder=array(
                                    'order'=>$orddata,
                                    'payments'=>$res['payments'],
                                    'artwork'=>$res['artwork'],
                                    'artlocations'=>$res['artlocations'],
                                    'artproofs'=>$res['proofdocs'],
                                    'message'=>$res['message'],
                                    'order_system'=>$res['order_system_type'],
                                    'locrecid'=>$locking,
                                );
                            } else {
                                $leadorder=array(
                                    'order'=>$orddata,
                                    'payments'=>$res['payments'],
                                    'artwork'=>$res['artwork'],
                                    'artlocations'=>$res['artlocations'],
                                    'artproofs'=>$res['proofdocs'],
                                    'message'=>$res['message'],
                                    'contacts'=>$res['contacts'],
                                    'order_items'=>$res['order_items'],
                                    'order_system'=>$res['order_system_type'],
                                    'shipping'=>$res['shipping'],
                                    'shipping_address'=>$res['shipping_address'],
                                    'billing'=>$res['order_billing'],
                                    'charges'=>$res['charges'],
                                    'claydocs' => $res['claydocs'],
                                    'previewdocs' => $res['previewdocs'],
                                    'shipdocs' => $res['shipdocs'],
                                    'delrecords'=>[],
                                    'locrecid'=>$locking,
                                );
                            }
                            usersession($leadsession, $leadorder);
                        }
                    }
                }
            }
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }


    public function payment_save()
    {
        if ($this->isAjax()) {
            $mdata = array();
            $postdata=$this->input->post();
            $ordersession = ifset($postdata, 'ordersession', 'unkn');
            $leadorder = usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }

                $payment = usersession('newpayment');
                if (empty($payment)) {
                    $error = $this->restore_orderdata_error;
                } else {
                    $postdata = $this->input->post();
                    $payment['type'] = $postdata['paytype'];
                    $res = $this->leadorder_model->payment_save($leadorder, $payment, $ordersession);
                    $error = $res['msg'];
                    if ($res['result'] == $this->success_result) {
                        $error = '';
                        $leadorder = usersession($ordersession);
                        $payments = $leadorder['payments'];
                        $order = $leadorder['order'];
                        // Build view
                        $mdata['content'] = $this->load->view('leadordernew/payments_history_view', ['payments' => $payments], TRUE);
                        // Total
                        $subtotal = $order['item_cost'] + $order['item_imprint'] + floatval($order['mischrg_val1']) + floatval($order['mischrg_val2']) - floatval($order['discount_val']);
                        $mdata['item_subtotal'] = MoneyOutput($subtotal);
                        $mdata['ordersystem'] = $leadorder['order_system'];
                        $mdata['balanceopen'] = 1;
                        if ($order['brand']=='SR') {
                            $checkoutlink = $this->config->item('srcheckoutlink').$order['checkout_link'];
                        } else {
                            $checkoutlink = $this->config->item('btcheckoutlink').$order['checkout_link'];;
                        }
                        $mdata['total_due']=$this->load->view('leadordernew/balancedue_view', ['order' => $order, 'checkoutlink' => $checkoutlink], TRUE);
                        $mdata['payment_total'] = MoneyOutput($order['payment_total']);
                    }
                }
            }

            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function updatetrackqtyinfo()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $error = $this->restore_orderdata_error;
            $postdata = $this->input->post();
            $ordersession = (isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder = usersession($ordersession);
            if (!empty($leadorder)) {
                $res = $this->leadorder_model->updatetrackinfo($leadorder, $postdata, $ordersession);
                $error = $res['msg'];
                if (isset($res['oldval'])) {
                    $mdata['oldval'] = $res['oldval'];
                }
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $leadorder = usersession($ordersession);
                    $order_items = $leadorder['order_items'];
                    $shipstatus = $this->leadorder_model->_leadorderview_shipping_status($leadorder);
                    $mdata['content'] = $this->_prepare_tracking_content($order_items, $shipstatus, 1);
                }
            }
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function newtrackcode()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $error = $this->restore_orderdata_error;
            $postdata = $this->input->post();
            $ordersession = (isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder = usersession($ordersession);
            if (!empty($leadorder)) {
                $res = $this->leadorder_model->newtrackcode($leadorder, $postdata, $ordersession);
                $error = $res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $mdata['tracking'] = $res['tracking'];
                    $leadorder = usersession($ordersession);
                    $order_items = $leadorder['order_items'];
                    $shipstatus = $this->leadorder_model->_leadorderview_shipping_status($leadorder);
                    $mdata['content'] = $this->_prepare_tracking_content($order_items, $shipstatus, 1);
                }
            }
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function leadorder_save() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_orderdata_error;
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (!empty($leadorder)) {
                $this->load->model('leadorder_model');
                $res=$this->leadorder_model->save_order($leadorder, $this->USR_ID, $ordersession);
                $error=$res['msg'];

                if ($res['result']==$this->success_result) {
                    $error = '';
                    if (isset($postdata['locrecid'])) {
                        $this->engaded_model->clean_engade($postdata['locrecid']);
                    }
                    $callpage = 'leadorder';
                    if (isset($postdata['callpage'])) {
                        $callpage = $postdata['callpage'];
                    }
                    $mdata['color'] = 0;
                    if ($callpage == 'inventory') {
                        // Try to restore Printshop color
                        $printshop = usersession('inventleadorder');
                        if (!empty($printshop)) {
                            $mdata['color'] = $printshop['inventcolor'];
                        }
                    }
                    // Get Data about Engaded records
                    $order_id = $res['order_id'];
                    $mdata['newplaceorder'] = $res['newplaceorder'];
                    if ($res['newplaceorder'] == 1) {
                        $mdata['popupmsg'] = $res['popupmsg'];
                        $mdata['finerror'] = $res['finerror'];
                    }
                    $mdata['order'] = $res['order_id'];
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }


    // Function update lock order
    private function _lockorder($leadorder) {
        $out=array('result'=>$this->error_result, 'msg'=>$this->locktimeout);
        if (!isset($leadorder['locrecid'])) {
            $out['result']=$this->success_result;
        } elseif (intval($leadorder['locrecid'])==0) {
            $out['result']=$this->success_result;
        } else {
            $locrecid=$leadorder['locrecid'];
            $res=$this->engaded_model->update_lockedid($locrecid);
            if ($res['result']==$this->success_result) {
                $out['result']=$this->success_result;
            }
        }
        return $out;
    }

    // New Lock Time
    private function _leadorder_locktime() {
        if ($this->input->ip_address()=='127.0.0.1') {
            $timeout=(time()+$this->config->item('loctimeout_local'))*1000;
        } else {
            $timeout=(time()+$this->config->item('loctimeout'))*1000;
        }
        return $timeout;
    }

    public function show_update_details()
    {
        if ($this->isAjax()) {
            $artwork_history_id=$this->input->post('artwork_history_id');
            $mdata=array();
            $error='Empty History Content';
            if ($artwork_history_id) {
                $this->load->model('artwork_model');
                $res=$this->artwork_model->get_updatehistory_details($artwork_history_id);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $options=array(
                        'head'=>$res['head'],
                        'details'=>$res['details'],
                    );
                    $mdata['content']=$this->load->view('leadordernew/history_update_view', $options, TRUE);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function showproofdoc()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error = $this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }

                $artwork_proof_id=$this->input->post('proofdoc');
                $this->load->model('artlead_model');
                $res = $this->artlead_model->show_atproofdocnew($leadorder, $artwork_proof_id, $ordersession);
                if ($res['result'] == $this->error_result) {
                    $error = $res['msg'];
                } else {
                    $proofdoc=$res['outproof'];
                    if ($proofdoc['artwork_proof_id']>0) {
                        $mdata['proofdocurl']=$proofdoc['proof_name'];
                    } else {
                        $fullpreload=$this->config->item('upload_path_preload');
                        $shpreload=$this->config->item('pathpreload');
                        $mdata['proofdocurl']=  str_replace($fullpreload,$shpreload, $proofdoc['proof_name']);
                    }
                    $mdata['proofdocname']=$proofdoc['source_name'];
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function send_checkout_invite()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $error = $this->restore_orderdata_error;
            $postdata = $this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (!empty($leadorder)) {
                $invite_name = ifset($postdata, 'invite_name','');
                $invite_email = ifset($postdata, 'invite_email','');
                $subject = ifset($postdata, 'subject', '');
                $msgoptions = [
                    'invite_name' => $invite_name,
                    'invite_email' => $invite_email,
                    'subject' => $subject,
                ];
                if (isset($postdata['cc_email']) && !empty($postdata['cc_email'])) {
                    $msgoptions['cc_email'] = $postdata['cc_email'];
//                    $msgoptions['cc_name'] = ifset($postdata, 'cc_name', '');
                }
                if (isset($postdata['bcc_email']) && !empty($postdata['bcc_email'])) {
                    $msgoptions['bcc_email'] = $postdata['bcc_email'];
//                    $msgoptions['bcc_name'] = ifset($postdata, 'bcc_name','');
                }
                $res=$this->leadorder_model->send_checkout_invite($leadorder, $msgoptions, $this->USR_ID, $ordersession);
                $error = $res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $history = $res['history'];
                    $mdata['histoyview'] = $this->load->view('leadordernew/update_history_view', ['history' => $history], TRUE);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    private function _shipwarning_confirm_view($options)
    {
        $content=$this->load->view('leadordernew/shipcost_warning_view', $options, TRUE);
        return $content;
    }

    private function _profit_data_view($order, $edit_mode=1) {
        $profoptions = [
            'profit' => $order['profit'],
            'profit_class' => $order['profit_class'],
            'profit_view' => 'money',
            'profit_perc' => $order['profit_perc'],
        ];
        $this->load->model('user_model');
        $usrdat = $this->user_model->get_user_data($this->USR_ID);
        if (ifset($usrdat, 'profit_view', 'points')=='Points') {
            $profoptions['profit']=round(floatval($order['profit'])*$this->config->item('profitpts'),0).' pts';
            $profoptions['profit_view']='points';
        }
        if (empty($order['order_cog'])) {
            $profoptions['profit_perc'] = $order['profit_project'];
            $content = $this->load->view('leadordernew/profit_project_view', $profoptions, TRUE);
        } else {
            $content = $this->load->view('leadordernew/profit_view', $profoptions, TRUE);
        }
        return $content;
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
                    $trackbody = $this->load->view('leadordernew/tracking_data_view', $tbodyoptions, TRUE);
                }
                $shipoptions['trackbody'] = $trackbody;
                $trackcontent = $this->load->view('leadordernew/tracking_view', $shipoptions, TRUE);
            }
        } elseif ($numcolors > 1) {
            // Multi Items Track
            $totalitems = 0;
            $tracktotal = 0;
            foreach ($order_items as $order_item) {
                $totalitems+=intval($order_item['item_qty']);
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
                            $trackbody = $this->load->view('leadordernew/tracking_data_view', $tbodyoptions, TRUE);
                        }
                        $shipoptions['trackbody'] = $trackbody;
                        if ($numpp > 0) {
                            $trackcontent.='<div class="fulflmshipping_track_separator">&nbsp;</div>';
                        }
                        $trackcontent.=$this->load->view('leadordernew/multitracking_view', $shipoptions, TRUE);
                        $numpp++;
                    }
                }
            }
            // Add total footer
            $trackcontent.=$this->load->view('leadordernew/multitracking_footer_view', $footeroptions, TRUE);
        }
        return $trackcontent;
    }

    public function leadorder_dublicate()
    {
        if ($this->isAjax()) {
            $mdata=array();
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                $this->load->model('leadorder_model');
                $res=$this->leadorder_model->dublicate_order($leadorder, $this->USR_ID);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $callpage = ifset($postdata,'current_page', 'orders');
                    $orddata = $res['order'];
                    $this->load->model('orders_model');
                    $dboptions=array(
                        'exclude'=>array(-4, -5, -2),
                        'brand' => ($orddata['brand']=='SR') ? 'SR' : 'BT',
                    );
                    $res['itemslist']=$this->orders_model->get_item_list($dboptions);
                    $res['proofdocs'] = [
                        'head' => [
                            'status' => 'Not Approved',
                            'class' => 'notapproval',
                            'apprtime' => '',
                        ],
                        'options' => [],
                        'proofs' => [],
                        'historical' => 0,
                    ];
                    $res['previewdocs'] = [
                        'historical' => 0,
                        'options' => [],
                        'previews' => [],
                    ];
                    $res['claydocs'] = [
                        'historical' => 0,
                        'options' => [],
                        'clays' => [],
                    ];
                    $res['nethistory'] = [];
                    $mdata['cancelorder'] = $res['order']['is_canceled'];
                    $leadsession='leadorder'.uniq_link(15);
                    // Generate new session
                    $options = [];
                    $options['current_page'] = $callpage;
                    $options['leadsession'] = $leadsession;
                    $options['mapuse'] = empty($this->config->item('google_map_key')) ? 0 : 1;
                    $head_options = [
                        'callpage' => $callpage,
                        'leadsession' => $leadsession,
                        'prvorder' => 0,
                        'nxtorder' => 0,
                        'copyorder' => 0,
                        'order_id' => $orddata['order_id'],
                        'brand' => $orddata['brand'],
                        'customer' => $orddata['customer_name'],
                        'order_num' => $orddata['order_num'],
                        'order_date' => $orddata['order_date'],
                        'order_confirm' => $orddata['order_confirmation'],
                        'edit' => 1,
                        'mapuse' => empty($this->config->item('google_map_key')) ? 0 : 1,
                    ];
                    $head_options['unlocked']=0;
                    $header = $this->load->view('leadordernew/header_view', $head_options, true);
                    $locking='';
                    $data=$this->template->_prepare_newleadorder_view($res, $this->USR_ID, $this->USR_ROLE, $this->USER_PAYMENT, 1);
                    $data['header'] = $header;
                    $content = $this->load->view('leadordernew/page_view', $data, true);
                    $mdata['content'] = $content;
                    if ($res['order_system_type']=='old') {
                        $leadorder=array(
                            'order'=>$orddata,
                            'payments'=>$res['payments'],
                            'artwork'=>$res['artwork'],
                            'artlocations'=>$res['artlocations'],
                            'artproofs'=>$res['proofdocs'],
                            'message'=>$res['message'],
                            'order_system'=>$res['order_system_type'],
                            'locrecid'=>$locking,
                        );
                    } else {
                        $leadorder=array(
                            'order'=>$orddata,
                            'payments'=>$res['payments'],
                            'artwork'=>$res['artwork'],
                            'artlocations'=>$res['artlocations'],
                            'artproofs'=>$res['proofdocs'],
                            'message'=>$res['message'],
                            'contacts'=>$res['contacts'],
                            'order_items'=>$res['order_items'],
                            'order_system'=>$res['order_system_type'],
                            'shipping'=>$res['shipping'],
                            'shipping_address'=>$res['shipping_address'],
                            'billing'=>$res['order_billing'],
                            'charges'=>$res['charges'],
                            'claydocs' => [],
                            'previewdocs' => [],
                            'shipdocs' => [],
                            'delrecords'=>[],
                            'locrecid'=>$locking,
                        );
                    }
                    usersession($leadsession, $leadorder);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function newmsgupdate()
    {
        if ($this->isAjax()) {
            $error='';
            $mdata=array();
            $postdata=$this->input->post();
            $ordersession=(isset($postdata['ordersession']) ? $postdata['ordersession'] : 0);
            $leadorder=usersession($ordersession);
            if (empty($leadorder)) {
                $error=$this->restore_orderdata_error;
            } else {
                // Lock Edit Record
                $locres=$this->_lockorder($leadorder);
                if ($locres['result']==$this->error_result) {
                    $leadorder=usersession($ordersession, NULL);
                    $error=$locres['msg'];
                    $this->ajaxResponse($mdata, $error);
                }

                $newmsg=$this->input->post('newmsg');
                $error='Enter New Update Message';
                if (!empty($newmsg)) {
                    $dbupdate=(isset($postdata['updarebd']) ? $postdata['updarebd'] : 0);
                    $res=$this->leadorder_model->histore_msgupdate($leadorder, $newmsg, $this->USR_ID, $this->USER_REPLICA, $dbupdate, $ordersession);
                    $error=$res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error='';
                        $leadorder=usersession($ordersession);
                        $data=array(
                            'history'=>$leadorder['message']['history'],
                        );
                        $mdata['content']=$this->load->view('leadordernew/update_history_view', $data, TRUE);
                    }
                }
            }
            // Calc new period for lock
            $mdata['loctime'] = $this->_leadorder_locktime();
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }
}