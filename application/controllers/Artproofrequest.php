<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Artproofrequest extends MY_Controller
{

    /* Task stages */
    private $NO_ART = '06_noart';
    private $REDRAWN = '05_notredr';
    private $TO_PROOF = '03_notprof';
    private $NEED_APPROVAL = '02_notapprov';
    private $JUST_APPROVED = '01_notplaced';
    private $NO_VECTOR = '04_notvector';
    private $ART_PROOF = 'Art Proof';

    private $NO_ART_REMINDER = 'Need Art Reminder';
    private $NEED_APPROVE_REMINDER = 'Need Approval Reminder';

    protected $restore_artdata_error = 'Connection Lost. Please, recall function';

    private $nonredrawn = array('ai', 'pdf', 'eps');
    private $logo_imageext = array('jpg', 'jpeg', 'png', 'gif');

    private $mimetypes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'eps' => 'image/x-eps',
        'ai' => 'application/pdf', // 'application/postscript',
        'pdf' => 'application/pdf',
        'psd' => 'image/vnd.adobe.photoshop',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->load->model('useractivity_model');
    }

    public function index()
    {
    }

    /* Update common data about Art Work */
    public function art_commonupdate() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $fldname=$postdata['field'];
            $value=$postdata['value'];
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $artdata['artwork'][$fldname]=$value;
                if ($fldname=='item_id') {
                    if ($value > 0) {
                        $artdata['artwork']['other_item'] = '';
                    }
                }
                usersession($artsession, $artdata);
                $error='';
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    /* search item  */
    public function art_search_item() {
        $item=$this->input->get('term');
        $this->load->model('artwork_model');
        $get_dat=$this->artwork_model->search_items($item);
        echo json_encode($get_dat);
    }

    /* Change Item ID */
    /* Change Item */
    public function art_itemchange() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $item_id=$postdata['item_id'];
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                /* Search data */
                $this->load->model('artwork_model');
                $res=$this->artwork_model->search_itemid($artdata, $item_id, $artsession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error = '';
                    $mdata['item_number']=$res['item_number'];
                    $mdata['item_name']=$res['item_name'];
                    $mdata['other_label']='';
                    $mdata['other_show']=0;
                    if (!empty($res['other_item'])) {
                        $mdata['other_show']=1;
                        $mdata['other_label']=$res['other_item'];
                    }
//                    $mdata['imprints']=0;
//                    $imprselect=array();
//                    if (count($res['imprints']) >0 ) {
//                        foreach ($artdata['locations'] as $locrow) {
//                            $defval=$locrow['art_location'];
//                            $improptions=array(
//                                'artwork_art_id'=>$locrow['artwork_art_id'],
//                                'locs'=>$res['imprints'],
//                                'defval'=>$defval,
//                            );
//                            $imprint_locations=$this->load->view('artpage/imprint_location_view',$improptions,TRUE);
//                            $mdata['imprints']=$mdata['imprints']+1;
//                            $imprselect[$locrow['artwork_art_id']]=$imprint_locations;
//                        }
//                    }
//                    $mdata['imprselect']=$imprselect;
                    $artwork = $artdata['artwork'];
                    $locations = $artdata['locations'];
                    $imprints=$this->artwork_model->get_location_imprint($item_id);
                    $mdata['content'] = $this->template->build_proofreq_locationsview($artwork['artwork_id'], $locations, $imprints);

                }
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    /* Add Location */
    public function art_newlocation()
    {
        if ($this->isAjax()) {
            $mdata = [];
            $error = $this->restore_artdata_error;
            $postdata = $this->input->post();
            $artsession = ifset($postdata, 'artsession', 'failsession');
            $artdata = usersession($artsession);
            if (!empty($artdata)) {
                $this->load->model('artwork_model');
                $artwork_id = $postdata['artwork_id'];
                $art_type = $postdata['art_type'];
                if ($art_type == 'Logo') {
                    $mdata['content'] = $this->load->view('artpage/upload_artlogo_view', array('artwork_id' => $artwork_id), TRUE);
                    $error='';
                } elseif ($art_type == 'Repeat') {
                    /* Get Orders which was approveed */
                    $mdata['content'] = $this->load->view('artpage/select_archiveord_view', array('artwork_id' => $artwork_id), TRUE);
                    $error = '';
                } elseif ($art_type == 'Reference') {
                    // Get attachments
                    $artwork = $artdata['artwork'];
                    $attachs = $this->artwork_model->get_attached_logos($artwork['mail_id']);
                    $mdata['content'] = $this->load->view('artpage/reference_logo_view', array('artwork_id' => $artwork_id, 'attachs' => $attachs), TRUE);
                    $error = '';
                } else {
                    $data = array('usertext' => '', 'art_type' => 'Text',);
                    $res = $this->artwork_model->add_location($artdata, $data, $artwork_id, $art_type, $artsession);
                    $error = $res['msg'];
                    if ($res['result'] == $this->success_result) {
                        $error='';
                        $imprints = $this->artwork_model->get_location_imprint($artdata['artwork']['item_id']);
                        $mdata['content'] = $this->template->build_proofreq_locationsview($artdata['artwork']['artwork_id'], $res['locations'], $imprints);
                        $mdata['locationtotal'] = count($res['locations']);
                    }
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function art_redrawattach() {
        $this->load->helper('upload');
        $filename = '';
        $filesize = 0;
        $file = null;
        $path = $this->config->item('upload_path_preload');

        $arrayext=array('jpg','gif', 'jpeg', 'pdf', 'ai', 'eps','doc', 'docx', 'png');
        if (isset($_GET['qqfile'])) {
            $file = new qqUploadedFileXhr();
        } elseif (isset($_FILES['qqfile'])) {
            $file = new qqUploadedFileForm();
        } elseif (isset($_POST['qqfile'])) {
            $file = new qqUploadedFileXhr();
        } else {
            die('{error: "server-error file not passed"}');
        }

        if ($file) {
            $filename = $file->getName();
            $filesize = $file->getSize();

            if ($filesize == 0)
                die('{error: "server-error file size is zero"}');

            $pathinfo = pathinfo($file->getName());

            $filename = uniq_link(12);
            $ext = strtolower($pathinfo['extension']);
            if (!in_array($ext, $arrayext )) {
                $these = implode(', ', $arrayext);
                echo (json_encode(array('success' => false, 'error' => 'File has an invalid extension, it should be one of '. $these . '.')));
                exit();
            } else {
                $ressave = $file->save($path . $filename . '.' . $ext);
                if ($ressave) {
                    if ($ext=='eps') {
                        echo (json_encode(array('success' => true, 'uplsource' => $filename . '.' . $ext, 'filename' => $path.$filename . '.' . $ext, 'filesize' => $filesize,'source'=>$file->getName())));
                    } else {
                        $mimeext = $this->mimetypes[$ext];
                        $mimetype = mime_content_type($path . $filename . '.' . $ext);
                        if ($mimetype==$mimeext) {
                            echo (json_encode(array('success' => true, 'uplsource' => $filename . '.' . $ext, 'filename' => $path.$filename . '.' . $ext, 'filesize' => $filesize,'source'=>$file->getName())));
                        } else {
                            @unlink($path . $filename . '.' . $ext);
                            // Insert data into log
                            $this->db->set('file_name', $file->getName());
                            $this->db->set('file_ext', $mimetype);
                            if (isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER'])) {
                                $this->db->set('page_call',$_SERVER['HTTP_REFERER']);
                            }
                            if (isset($_SERVER['HTTP_HOST']) && !empty($_SERVER['HTTP_HOST'])) {
                                $this->db->set('site', $_SERVER['HTTP_HOST']);
                            }
                            $this->db->set('user_ip', $this->input->ip_address());
                            $this->db->set('user_id', $this->USR_ID);
                            $this->db->insert('ts_uploadfile_logs');
                            echo(json_encode(array('success' => false, 'error' => 'Error During save File. Mime Type '.$mimetype.' Need '.$mimeext)));
                        }
                    }
                } else {
                    echo (json_encode(array('success' => false,'error'=> 'Error During save File. Error during transfer file to storage')));
                }
                exit();
            }
        } else {
            echo (json_encode(array('success' => false,'path'=>$path)));
            exit();
        }

        die('{error: "server-error query params not passed"}');
    }

    /* Add new ARTWORK location */
    public function art_addlocation() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession= ifset($postdata, 'artsession',  'failsession');
            $artwork_id = ifset($postdata, 'artwork_id',0);
            $art_type = ifset($postdata, 'art_type','');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $this->load->model('artwork_model');
                if ($art_type=='Reference') {
                    $res=$this->artwork_model->add_referencelocation($artdata, $postdata, $artwork_id,$art_type, $artsession);
                } else {
                    $res=$this->artwork_model->add_location($artdata, $postdata, $artwork_id,$art_type, $artsession);
                }
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $artwork = $artdata['artwork'];
                    $imprints=$this->artwork_model->get_location_imprint($artwork['item_id']);
                    $mdata['content'] = $this->template->build_proofreq_locationsview($artwork['artwork_id'], $res['locations'], $imprints);
                    $mdata['locationtotal'] = count($res['locations']);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    /* redraw add popup */
    public function art_newlogoupload() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $location_id=$this->input->post('location_id',0);
            $mdata['content']=$this->load->view('artpage/redrawlogo_upload_view',array('location_id'=>$location_id),TRUE);
            $this->ajaxResponse($mdata, $error);
        }
    }
    /* Return name of ART logo file */
    public function art_newartupload() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $filename=$this->input->post('filename');
            $docname=$this->input->post('doc_name');
            $data=$this->input->post('data','1');
            $mdata['content']=$this->load->view('artpage/artlogo_upload_view',array('filename'=>$filename, 'doc_name'=>$docname,'data'=>$data),TRUE);
            $this->ajaxResponse($mdata, $error);
        }
    }

    /* show new redrawn inpopup */
    public function art_newredrawn() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $filename=$this->input->post('filename');
            $docname=$this->input->post('doc_name');
            $data=$this->input->post('data','1');
            $mdata['content']=$this->load->view('artpage/vectorfile_view',array('filename'=>$filename, 'doc_name'=>$docname,'data'=>$data),TRUE);
            $this->ajaxResponse($mdata, $error);
        }
    }

    /* Show templates for choice */
    function art_showtemplates() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $this->load->model('artwork_model');
                $res=$this->artwork_model->get_templates($artdata);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $templates=$res['templates'];
                    $templ_options=array();
                    if (count($templates)==0) {
                        $error='Empty list of Templates';
                    } else {
                        $templ_options['templates_list']=$this->load->view('artpage/templates_list_view',array('templates'=>$templates),TRUE);
                        $mdata['content']=$this->load->view('artpage/item_templates_view',$templ_options,TRUE);
                    }
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    /* return URL of Vector file */
    function art_showtemplate() {
        if ($this->isAjax()) {
            $mdata=array();
            $item_id=$this->input->post('item_id');
            $this->load->model('artwork_model');
            $res=$this->artwork_model->get_template($item_id);
            $error=$res['msg'];
            if ($res['result']==$this->success_result) {
                $mdata['fileurl']=$res['template'];
                $mdata['filename']=$res['item_name'];
                $error='';
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    /* Show list of Available to Assign Orders */
    public function art_assignord() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='Empty List of Orders for Art Connect';
            $this->load->model('orders_model');
            $orderdat=$this->orders_model->get_nonassignorders();
            if (count($orderdat)>0) {
                $mdata['content']=$this->load->view('artpage/order_assign_view',array('orders'=>$orderdat),TRUE);
                $error='';
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    /* Save choice of Assigned Order */
    public function art_newassign() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $order_id=$postdata['order_id'];
            $order_num=$postdata['order_num'];
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $artwork = $artdata['artwork'];
                $artwork['order_id'] = $order_id;
                $artwork['order_num'] = $order_num;
                $artdata['artwork'] = $artwork;
                usersession($artsession,$artdata);
                $error='';
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    /* Show popup for upload new Proofs */
    public function art_newproofupload() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $artwork_id=$this->input->post('artwork_id');
            // Create Session for uploads
            $data=array(
                'artwork_id'=>$artwork_id,
                'docs'=>array(),
            );
            $uploadsess='proofupload'.uniq_link(15);
            usersession($uploadsess, $data);
            // Popup Options
            $options=array(
                'artwork_id'=>$artwork_id,
                'uplsess'=>$uploadsess,
            );
            $mdata['content']=$this->load->view('artpage/proofs_upload_view',$options,TRUE);
            $this->ajaxResponse($mdata, $error);
        }
    }
    /* Upload File */
    public function proofattach() {
        $this->load->helper('upload');
        // Restore session
        $path = $this->config->item('upload_path_preload');
        // Check a folder
        createPath($this->config->item('pathpreload'));
        // Allowed Extensions
        $arrayext=array('pdf','PDF');
        if (isset($_GET['qqfile'])) {
            $file = new qqUploadedFileXhr();
            $data=$this->input->get();
        } elseif (isset($_FILES['qqfile'])) {
            $file = new qqUploadedFileForm();
        } elseif (isset($_POST['qqfile'])) {
            $file = new qqUploadedFileXhr();
            $data=$this->input->post();
        } else {
            die('{error: "server-error file not passed"}');
        }

        if ($file) {
            $filename = $file->getName();
            $filesize = $file->getSize();
            if ($filesize == 0)
                die('{error: "server-error file size is zero"}');
            $pathinfo = pathinfo($filename);
            $newfilename=uniq_link(12);
            $ext = strtolower($pathinfo['extension']);
            if (!in_array($ext, $arrayext )) {
                $these = implode(', ', $arrayext);
                echo (json_encode(array('success' => false, 'error' => 'File has an invalid extension, it should be one of '. $these . '.')));
                exit();
            } else {
                $ressave = $file->save($path . $newfilename . '.' . $ext);
                if ($ressave) {
                    if ($ext=='eps') {
                        $this->load->model('artproof_model');
                        $this->artproof_model->add_proofdoc_log($data['artwork_id'], $this->USR_ID, $path . $newfilename . '.' . $ext, $filename, 'Upload');
                        // Build new content
                        echo (json_encode(array('success' => true, 'filename'=> $newfilename. '.' . $ext, 'srcname'=>$filename)));
                    } else {
                        $mimeext = $this->mimetypes[$ext];
                        $mimetype = mime_content_type($path . $newfilename . '.' . $ext);
                        if ($mimetype==$mimeext) {
                            // Add new file to data
                            $this->load->model('artproof_model');
                            $this->artproof_model->add_proofdoc_log($data['artwork_id'], $this->USR_ID, $path . $newfilename . '.' . $ext, $filename, 'Upload');
                            // Build new content
                            echo (json_encode(array('success' => true, 'filename'=> $newfilename. '.' . $ext, 'srcname'=>$filename)));
                        } else {
                            @unlink($path . $filename . '.' . $ext);
                            // Insert data into log
                            $user=usersession('usr_data');
                            $usrid = ifset($user,'id',0);
                            $this->db->set('file_name', $file->getName());
                            $this->db->set('file_ext', $mimetype);
                            if (isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER'])) {
                                $this->db->set('page_call',$_SERVER['HTTP_REFERER']);
                            }
                            if (isset($_SERVER['HTTP_HOST']) && !empty($_SERVER['HTTP_HOST'])) {
                                $this->db->set('site', $_SERVER['HTTP_HOST']);
                            }
                            $this->db->set('user_ip', $this->input->ip_address());
                            if ($usrid) {
                                $this->db->set('user_id', $usrid);
                            }
                            $this->db->insert('ts_uploadfile_logs');
                            echo(json_encode(array('success' => false, 'error' => 'Error During save File')));
                        }
                    }
                } else {
                    echo (json_encode(array('success' => false,'error'=> 'Error During save File')));
                }
                exit();
            }
        } else {
            echo (json_encode(array('success' => false,'path'=>$path)));
            exit();
        }
        die('{error: "server-error query params not passed"}');
    }

    public function art_showuplproofdocs() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $uploadsession=(isset($postdata['uploadsession']) ? $postdata['uploadsession'] : 'failsession');
            $data=usersession($uploadsession);
            if (empty($data)) {
                $error='Session Expired. Please, recall form';
            } else {
                $docs=$data['docs'];
                $content='';
                foreach ($docs as $row) {
                    $voptions=array(
                        'filename'=>$row['filename'],
                        'doc_name'=>$row['filename'],
                        'data'=>$row['id'],
                    );
                    $content.=$this->load->view('artpage/vectorfile_view',$voptions,TRUE);
                }
                $mdata['content']=$content;
                $mdata['numrec']=count($docs);
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    public function art_deluplproofdocs() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $postdata=$this->input->post();
            $uploadsession=(isset($postdata['uploadsession']) ? $postdata['uploadsession'] : 'failsession');
            $data=usersession($uploadsession);
            if (empty($data)) {
                $error='Session Expired. Please, recall form';
            } else {
                $docs=$data['docs'];
                $id=$this->input->post('id');
                $newdocs=array();
                $content='';
                foreach ($docs as $row) {
                    if ($row['id']!=$id) {
                        $newdocs[]=$row;
                        $voptions=array(
                            'filename'=>$row['filename'],
                            'doc_name'=>$row['filename'],
                            'data'=>$row['id'],
                        );
                        $content.=$this->load->view('artpage/vectorfile_view',$voptions,TRUE);
                    } else {
                        // Find data
                        $this->load->model('artproof_model');
                        $this->artproof_model->add_proofdoc_log($data['artwork_id'], $this->USR_ID, $row['filesource'], $row['filename'], 'Cancel Upload');
                    }
                }
                $data['docs']=$newdocs;
                $mdata['content']=$content;
                $mdata['numrec']=  count($newdocs);
                usersession($uploadsession, $data);
            }
            $this->ajaxResponse($mdata, $error);
        }
    }


    /* save list of new proofs */
    public function art_saveproofload() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            // Restore from session
            $postdata=$this->input->post();
            // $uploadsession=(isset($postdata['uploadsession']) ? $postdata['uploadsession'] : 'failsession');
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (empty(!$artdata)) {
                $this->load->model('artwork_model');
                $result=$this->artwork_model->add_prooffile($artdata, $postdata['proofdoc'], $postdata['sourcename'], $this->USR_ID, $artsession);
                $error=$result['msg'];
                if ($result['result']==$this->success_result) {
                    $error='';
                    /* All OK - show data */
                    $proofdat=$result['proofs'];
                    $proofs_view = $this->load->view('proofrequest/proofs_list_view', ['proofs'=>$proofdat],TRUE);
                    $mdata['content'] = $proofs_view;
                    $mdata['proofdoctotal'] = count($proofdat);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    /* Mark proof as assign */
    public function art_aproveproof() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $proof_id=$postdata['proof_id'];
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $this->load->model('artwork_model');
                $res=$this->artwork_model->approve_proof($proof_id, $artdata, $this->USR_ID, $artsession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $proofdat=$res['proofs'];
                    $approved = $res['approved'];
                    $proofs_view = $this->load->view('proofrequest/proofs_list_view', ['proofs'=>$proofdat],TRUE);
                    $approved_view = $this->load->view('proofrequest/proofs_approved_view', ['proofs'=>$approved],TRUE);
                    $mdata['proofcontent'] = $proofs_view;
                    $mdata['approvecontent'] = $approved_view;
                    $mdata['proofdoctotal'] = count($proofdat);
                    $mdata['appovdoctotal'] = count($approved);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    /* Prepare Email for Approve */
    public function art_approvemail() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $template=$this->ART_PROOF;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $artwork = $artdata['artwork'];
                $this->load->model('user_model');
                $this->load->model('email_model');
                $userdat=$this->user_model->get_user_data($this->USR_ID);
                $user_name=$userdat['user_name'];
                $brand = $this->menuitems_model->get_current_brand();
                $error='';
                if ($template) {
                    if ($brand=='SR') {
                        $template = 'SR '.$template;
                    } else {
                        $template = 'SB '.$template;
                    }
                    $mail_template = $this->email_model->get_emailtemplate_byname($template);
                    if ($artwork['order_id']) {
                        $msgdat="BT".$artwork['order_num'];
                        $doc_type='Order';
                    } else {
                        $msgdat="PR".$artwork['proof_num'];
                        $doc_type='Proof Request';
                    }
                    if ($artwork['item_id']=='-1') {
                        if ($artwork['other_item']) {
                            $itemname=$artwork['other_item'];
                        } else {
                            $itemname='';
                        }
                    } else {
                        $itemname=$artwork['item_name'];
                    }
                    $message=$mail_template['email_template_body'];
                    $message=str_replace('<<customer_name>>', $artwork['customer'], $message);
                    // $message=str_replace('<<item_name>>', $artdata['item_name'], $message);
                    $message=str_replace('<<item_name>>', $itemname, $message);
                    $message=str_replace('<<user_name>>', $user_name, $message);
                    $message=str_replace('<<document_type>>',$doc_type,$message);
                    $subj=str_replace('<<order_number>>', $msgdat, $mail_template['email_template_subject']);
                    $subj=str_replace('<<document_type>>',$doc_type,$subj);
                    $subj=str_replace('<<item_name>>', $itemname, $subj);
                } else {
                    $subj='BLUETRACK Art proof ';
                    $message='';
                }
                if ($artwork['brand']=='SR') {
                    $artemail=$this->config->item('art_srdept_email');
                } else {
                    $artemail=$this->config->item('art_dept_email');
                }

                $options=array(
                    'artwork_id'=>$artwork['artwork_id'],
                    'from'=>$artemail,
                    'tomail'=>$artwork['customer_email'],
                    'subject'=>$subj,
                    'message'=>$message,
                );
                $mdata['content']=$this->load->view('artpage/approve_email_view',$options,TRUE);

            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    /* Send proofs to customer */
    public function art_sendproofs() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $data=$this->input->post();
            $artsession=(isset($data['artsession']) ? $data['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $numproofs = intval(ifset($data,'numproofs',0));
                $error = 'Check Proofs before send Notification';
                if ($numproofs > 0) {
                    $brand = $this->menuitems_model->get_current_brand();
                    $data['brand'] = $brand;
                    $this->load->model('artwork_model');
                    $res=$this->artwork_model->send_proof_approve($data, $artdata, $this->USR_ID, $artsession);
                    $error=$res['msg'];
                    if ($res['result']==$this->success_result) {
                        /* Build new content for proofs */
                        $error='';
//                        $proofdat=$res['proofs'];
//                        $proofs_view=$this->load->view('artpage/prooflist_edit_view',array('proofs'=>$proofdat,'artwork_id'=>$artdata['artwork_id']),TRUE);
//                        $mdata['content']=$proofs_view;
                    }
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    /* Show approved file */
    public function art_approvedshow() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $proof_id=$postdata['proof_id'];
            $artdata=usersession($artsession);
            if (empty($artdata)) {
            } else {
                $this->load->model('artwork_model');
                $res=$this->artwork_model->get_approved($artdata, $proof_id);
                $error=$res['msg'];
                if ($res['result']==$this->error_result) {
                } else {
                    $error='';
                    $mdata['url']=$res['url'];
                    $mdata['filename']=$res['filename'];
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    public function art_approvedrevert() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $proof_id=$postdata['proof_id'];
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $this->load->model('artwork_model');
                $res=$this->artwork_model->art_revert_approved($artdata, $proof_id, $this->USR_ID, $artsession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $proofdat = $res['proofs'];
                    $approved = $res['approved'];
                    $mdata['proof_content'] = $this->load->view('proofrequest/proofs_list_view', ['proofs'=>$proofdat],TRUE);
                    $mdata['content'] = $this->load->view('proofrequest/proofs_approved_view', ['proofs'=>$approved],TRUE);
                    $mdata['proofdoctotal'] = count($proofdat);
                    $mdata['appovdoctotal'] = count($approved);
                }
            }

            $this->ajaxResponse($mdata, $error);
        }
    }

    /* Delete Approved Proofs */
    public function art_approveddelete() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $proof_id=$postdata['proof_id'];
            $artdata=usersession($artsession);
            if (empty(!$artdata)) {
                $this->load->model('artwork_model');
                $res=$this->artwork_model->art_delproof($artdata, $proof_id, $this->USR_ID, $artsession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $proofdat = $res['proofs'];
                    $approved = $res['approved'];
                    $mdata['proof_content'] = $this->load->view('proofrequest/proofs_list_view', ['proofs'=>$proofdat],TRUE);
                    $mdata['content'] = $this->load->view('proofrequest/proofs_approved_view', ['proofs'=>$approved],TRUE);
                    $mdata['proofdoctotal'] = count($proofdat);
                    $mdata['appovdoctotal'] = count($approved);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    public function art_changeusrtxt() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $art_id=$postdata['art_id'];
                $locitem = $postdata['locitem'];
                $artwork = $artdata['artwork'];
                $artwork_id = $artwork['artwork_id'];
                $this->load->model('artwork_model');
                $res=$this->artwork_model->get_artdata_locusrtxt($artdata, $locitem, $art_id);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $options = [
                        'artwork_id' => $artwork_id,
                        'usrtxt' => $res['usrtxt'],
                    ];
                    $mdata['title'] = $locitem=='customer_text' ? 'Enter Customer Text' : 'Type notes to Redraw Team';
                    $mdata['content']=$this->load->view('artpage/newarttext_view', $options,TRUE);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function art_saveusertext() {
        if ($this->isAjax()) {
            $mdata=array();
            $error = $this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $art_id = $postdata['art_id'];
                $newval = $postdata['newval'];
                $fldname = $postdata['field'];
                $this->load->model('artwork_model');
                $res=$this->artwork_model->save_artdata_locusrtxt($artdata, $art_id, $fldname, $newval, $artsession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $artwork = $artdata['artwork'];
                    $imprints=$this->artwork_model->get_location_imprint($artwork['item_id']);
                    $mdata['content'] = $this->template->build_proofreq_locationsview($artwork['artwork_id'], $res['locations'], $imprints);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    /* Open File content */
    public function art_openimg() {
        $url = $this->input->post('url');
        $filename = $this->input->post('file');
        /* Get extension */
        openfile($url, $filename);
    }

    /* Delete location */
    public function art_dellocation() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $art_id=$postdata['art_id'];
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $this->load->model('artwork_model');
                $res=$this->artwork_model->delete_location($artdata, $art_id, $artsession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $artwork = $artdata['artwork'];
                    $imprint_locations = $this->artwork_model->get_location_imprint($artwork['item_id']);
                    $mdata['content'] = $this->template->build_proofreq_locationsview($artwork['artwork_id'], $res['locations'], $imprint_locations);
                    $mdata['locationtotal'] = count($res['locations']);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    /* Popup with FONTS for select */
    public function art_fontselect() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $this->load->model('artwork_model');
            $fonts_popular=$this->artwork_model->get_fonts(array('is_popular'=>1));
            $fonts_other=$this->artwork_model->get_fonts(array('is_popular'=>0));
            if (count($fonts_popular)+count($fonts_other)==0) {
                $error='Empty list of fonts';
            } else {
                $mdata['content']=$this->load->view('artpage/font_select_view', ['fonts_popular'=>$fonts_popular,'fonts_other'=>$fonts_other],TRUE);
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function art_locationupdate() {
        if ($this->isAjax()) {
            $mdata=array();
            $error = $this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $locitem=$postdata['field'];
                $locvalue=$postdata['value'];
                $art_id=$postdata['art_id'];
                $this->load->model('artwork_model');
                $res=$this->artwork_model->artlocationdata_update($artdata, $locitem, $locvalue, $art_id, $artsession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $artwork = $artdata['artwork'];
                    $imprint_locations = $this->artwork_model->get_location_imprint($artwork['item_id']);
                    $mdata['content'] = $this->template->build_proofreq_locationsview($artwork['artwork_id'], $res['locations'], $imprint_locations);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    public function art_showfile() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $art_id=$postdata['art_id'];
            $type=$postdata['type'];
            $artworkdata=usersession($artsession);
            if (!empty($artworkdata)) {
                $this->load->model('artwork_model');
                $res=$this->artwork_model->logofilesrc($artworkdata, $art_id, $type);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $mdata['url']=$res['url'];
                    $mdata['filename']=$res['filename'];
                    $error='';
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    public function viewartsource() {
        $art_id=$this->input->get('id');
        $artsession=$this->input->get('artsession');
        if (empty($artsession)) {
            $artdata=usersession('artwork');
        } else {
            $artdata=usersession($artsession);
        }

        if (empty($artdata)) {
            echo $this->restore_artdata_error;
            die();
        }
        $locations=$artdata['locations'];
        $found=0;
        foreach ($locations as $row) {
            if ($row['artwork_art_id']==$art_id) {
                $found=1;
                $filename=$row['logo_srcpath'];
                break;
            }
        }
        if ($found==0) {
            echo 'Not Found';
            die();
        }
        if (empty($filename)) {
            echo 'File Not Found';
            die();
        }
        if ($art_id<0) {
            // New Location
            $filesource=  str_replace($this->config->item('pathpreload'), $this->config->item('upload_path_preload') , $filename);
        } else {
            $filesource=  str_replace($this->config->item('artwork_logo_relative'), $this->config->item('artwork_logo') , $filename);
        }
        if (!file_exists($filesource)) {
            echo 'Source File '.$filesource.' Not Found ';
            die();
        }
        $viewopt=array(
            'source'=>$filename,
        );
        list($width, $height, $type, $attr) = getimagesize($filesource);
        // Rate
        if ($width >= $height) {
            if ($width<=200) {
                $viewopt['width']=$width;
                $viewopt['height']=$height;
            } else {
                $rate=200/$width;
                $viewopt['width']=ceil($width*$rate);
                $viewopt['height']=ceil($height*$rate);
            }
        } else {
            if ($height<=200) {
                $viewopt['width']=$width;
                $viewopt['height']=$height;
            } else {
                $rate=200/$height;
                $viewopt['width']=ceil($width*$rate);
                $viewopt['height']=ceil($height*$rate);
            }
        }
        $content=$this->load->view('redraw/viewsource_view',$viewopt, TRUE);
        echo $content;
    }

    public function art_rdnoteview() {
        if ($this->isAjax()) {
            $mdata=array();
            $error = $this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $artwork_id=$artdata['artwork_id'];
                $art_id=$postdata['art_id'];
                $this->load->model('artwork_model');
                $res=$this->artwork_model->get_artdata_locrdnote($artdata, $art_id);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $mdata['content']=$this->load->view('artpage/newarttext_view',array('artwork_id'=>$artwork_id,'usrtxt'=>$res['usrtxt'],'title'=>'Type notes to Redraw Team'),TRUE);
                    $error='';
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    public function  art_rdnotesave() {
        if ($this->isAjax()) {
            $mdata=array();
            $error = $this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $art_id=$postdata['art_id'];
                $redraw_message=$postdata['redraw_message'];
                $this->load->model('artwork_model');
                $res=$this->artwork_model->save_artdata_locrdnote($artdata, $art_id, $redraw_message, $artsession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $mdata['content']=$res['content'];
                    $error='';
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    /* Change number of colors */
    public function art_savenumcolors() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='Connection Lost. Please, recall function';
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $art_id=$postdata['art_id'];
                $numcolors=$postdata['numcolors'];
                $this->load->model('artwork_model');
                $res=$this->artwork_model->artlocationdata_update($artdata, 'art_numcolors', $numcolors, $art_id, $artsession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    switch ($numcolors) {
                        case '':
                            $artdata=usersession($artsession);
                            $this->artwork_model->artlocationdata_update($artdata, 'art_color1', '', $art_id, $artsession);
                            $artdata=usersession($artsession);
                            $this->artwork_model->artlocationdata_update($artdata, 'art_color2', '', $art_id, $artsession);
                            $artdata=usersession($artsession);
                            $this->artwork_model->artlocationdata_update($artdata, 'art_color3', '', $art_id, $artsession);
                            $artdata=usersession($artsession);
                            $this->artwork_model->artlocationdata_update($artdata, 'art_color4', '', $art_id, $artsession);
                            break;
                        case 1:
                            $artdata=usersession($artsession);
                            $this->artwork_model->artlocationdata_update($artdata, 'art_color2', '', $art_id, $artsession);
                            $artdata=usersession($artsession);
                            $this->artwork_model->artlocationdata_update($artdata, 'art_color3', '', $art_id, $artsession);
                            $artdata=usersession($artsession);
                            $this->artwork_model->artlocationdata_update($artdata, 'art_color4', '', $art_id, $artsession);
                            break;
                        case 2:
                            $artdata=usersession($artsession);
                            $this->artwork_model->artlocationdata_update($artdata, 'art_color3', '', $art_id, $artsession);
                            $artdata=usersession($artsession);
                            $this->artwork_model->artlocationdata_update($artdata, 'art_color4', '', $art_id, $artsession);
                            break;
                        case 3:
                            $artdata=usersession($artsession);
                            $this->artwork_model->artlocationdata_update($artdata, 'art_color4', '', $art_id, $artsession);
                            break;
                        default:
                            break;
                    }
                    $artdata=usersession($artsession);
                    $artcolors=$this->artwork_model->get_artcolors($artdata, $art_id);
                    $artcolors['artwork_art_id']=$art_id;
                    $imprint_colors = $this->config->item('imprint_colors');
                    $colordat=$this->artwork_model->colordat_prepare($artcolors, $imprint_colors);
                    $mdata['content']=$this->load->view('artpage/artwork_coloroptions_view',$colordat,TRUE);
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
    }
    /* show form for colorcolorchoice */
    public function art_colorchoice() {
        if ($this->isAjax()) {
            $mdata=array();
            $error = $this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $art_id = $postdata['art_id'];
                $color_num = intval(str_replace('art_color', '', $postdata['color_num']));
                $this->load->model('artwork_model');
                $res=$this->artwork_model->get_artloc_numcolors($artdata, $art_id);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    if ($res['art_numcolors'] < $color_num) {
                        $error='Change #Colors for Edit Color';
                    } else {
                        $mdata['content']=$this->load->view('artpage/art_colorchoice_view', ['colors'=>$this->config->item('imprint_colors')],TRUE);
                        $error='';
                    }
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    /* Save color choice */
    public function art_savecolor() {
        if ($this->isAjax()) {
            $mdata=array();
            $error = $this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $art_id=$postdata['art_id'];
                $color_num = intval(str_replace('art_color','',$postdata['color_num']));
                $color_code = $postdata['color_code'];
                $error = 'Color Not Found';
                if (!empty($color_num)) {
                    $this->load->model('artwork_model');
                    $res=$this->artwork_model->artlocationcolor_update($artdata, $color_num, $color_code, $art_id, $artsession);
                    $error = $res['msg'];
                    if ($res['result']==$this->success_result) {
                        $error = '';
                        $artwork = $artdata['artwork'];
                        $imprints=$this->artwork_model->get_location_imprint($artwork['item_id']);
                        $mdata['content'] = $this->template->build_proofreq_locationsview($artwork['artwork_id'], $res['locations'], $imprints);
                    }
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
        show_404();
    }

    public function art_redrawupd() {
        if ($this->isAjax()) {
            $mdata=array();
            $error = $this->restore_artdata_error;
            $postdata=$this->input->post();
            $artsession=(isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            if (!empty($artdata)) {
                $art_id=$this->input->post('art_id');
                $redraw=$this->input->post('redraw');
                $this->load->model('artwork_model');
                $res=$this->artwork_model->art_redraw_update($artdata, $art_id, $redraw, $artsession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    $error='';
                    $mdata['newclass']=$res['artwork_class'];
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    public function artwork_history() {
        if ($this->isAjax()) {
            $mdata=array();
            $error=$this->restore_artdata_error;
            $postdata = $this->input->post();
            $artsession = (isset($postdata['artsession']) ? $postdata['artsession'] : 'failsession');
            $artdata = usersession($artsession);
            if (!empty($artdata)) {
                $error='';
                $artwork = $artdata['artwork'];
                $history=$artwork['art_history'];
                $mdata['content']=$this->load->view('artpage/history_view', ['histories'=>$history], TRUE);
            }
            $this->ajaxResponse($mdata, $error);
        }
    }

    // Save ART Request
    public function artwork_save() {
        if ($this->isAjax()) {
            $mdata=array();
            $error='';
            $data=$this->input->post();
            /* Try to save */
            $artsession=(isset($data['artsession']) ? $data['artsession'] : 'failsession');
            $artdata=usersession($artsession);
            $error=$this->restore_artdata_error;
            if (!empty($artdata)) {
                $this->load->model('artwork_model');
                $res=$this->artwork_model->save_artdata($data, $artdata, $this->USR_ID, $artsession);
                $error=$res['msg'];
                if ($res['result']==$this->success_result) {
                    // $error='';
                    $artwork = $artdata['artwork'];
                    $callpage = $artwork['callpage'];
                    $artwork_id = $res['artwork_id'];
                    $artwres = $this->artwork_model->get_artwork_details($artwork_id);
                    $error = $artwres['msg'];
                    if ($artwres['result']==$this->success_result) {
                        $error = '';
                        $mdata['callpage']=$callpage;
                        $artw = $artwres['artwork'];
                        if (!empty($artw['mail_id'])) {
                            $this->load->model('leads_model');
                            $updlead = $this->leads_model->update_artlead($artw['mail_id']);
                        }
                        $mdata['order_id'] = $mdata['email_id'] = 0;
                        if (!empty($artw['order_id'])) {
                            $mdata['order_id'] = $artw['order_id'];
                        } else {
                            $mdata['email_id'] = $artw['mail_id'];
                        }
                        if ($callpage=='leadspopup') {
                            $leaddata = $this->artwork_model->get_lead_email($artw['mail_id']);
                            $mdata['lead'] = $leaddata['lead_id'];
                        }
                    }
                }
            }
            $this->ajaxResponse($mdata, $error);
        }
    }
}
