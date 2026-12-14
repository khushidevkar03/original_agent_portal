<?php
namespace Businesstaxivaxi\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;
use Aws\S3\S3Client;
use Aws\S3\ObjectUploader;
use Aws\S3\MultipartUploader;
use Aws\Exception\MultipartUploadException;

if (!defined('AMAZON_BUCKET')) define('AMAZON_BUCKET', 'aws-pdf-bucket');
if (!defined('AMAZON_REGION')) define('AMAZON_REGION', 'us-east-2');
if (!defined('AMAZON_VERSION')) define('AMAZON_VERSION', '2006-03-01');
if (!defined('AMAZON_KEY')) define('AMAZON_KEY', 'AKIAUKXYWKYTSIOD3CH4');
if (!defined('AMAZON_SECRET')) define('AMAZON_SECRET', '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');

class MiceController extends AbstractActionController
{
    public function workspaceAction()
    {
        if ($r = $this->requireLogin()) return $r;
        try {
            $dashboard = $this->miceApi('dashboard');
            $apiError = '';
        } catch (\Exception $e) {
            $dashboard = array('total_projects'=>0,'active_projects'=>0,'upcoming_projects'=>0,'total_pax'=>0,'estimated_cost'=>0,'quoted_amount'=>0,'recent_projects'=>array());
            $apiError = $e->getMessage();
        }
        return $this->page('dashboard', array('dashboard' => $dashboard, 'apiError' => $apiError));
    }

    public function projectsAction()
    {
        if ($r = $this->requireLogin()) return $r;
        $filters = array('search' => trim($this->params()->fromQuery('search', '')), 'status' => trim($this->params()->fromQuery('status', '')));
        return $this->page('projects', array('projects' => $this->miceApi('projects', $filters), 'filters' => $filters));
    }

    public function createAction()
    {
        if ($r = $this->requireLogin()) return $r;
        return $this->projectForm();
    }

    public function mastersAction()
    {
        if ($r = $this->requireLogin()) return $r;
        $clientId = (int)$this->params()->fromQuery('client_id', 0);
        if (!$clientId) return new JsonModel(array('success'=>false,'error'=>'Client is required.'));
        try { return new JsonModel(array('success'=>true,'data'=>$this->miceApi('masters', array('client_admin_id'=>$clientId)))); }
        catch (\Exception $e) { $this->getResponse()->setStatusCode(500); return new JsonModel(array('success'=>false,'error'=>$e->getMessage())); }
    }

    public function editAction()
    {
        if ($r = $this->requireLogin()) return $r;
        return $this->projectForm((int) $this->params()->fromRoute('id'));
    }

    public function viewAction()
    {
        if ($r = $this->requireLogin()) return $r;
        $project = $this->miceApi('project', array('id' => (int) $this->params()->fromRoute('id')));
        if (!$project) { $this->getResponse()->setStatusCode(404); return $this->page('not-found'); }
        return $this->page('view', array('project' => $project));
    }

    public function addServiceAction()
    {
        if ($r = $this->requireLogin()) return $r;
        $id = (int) $this->params()->fromRoute('id');
        $project = $this->miceApi('project', array('id' => $id));
        if (!$project) return $this->redirect()->toRoute('taxivaxi-mice-projects');
        $errors = array(); $post = array('service_type' => trim($this->params()->fromQuery('service_type', '')));
        if ($this->getRequest()->isPost()) {
            $post = $this->getRequest()->getPost()->toArray();
            if (!$this->validCsrf()) $errors[] = 'Your form token expired. Please try again.';
            if (trim(isset($post['service_type']) ? $post['service_type'] : '') === '') $errors[] = 'Service type is required.';
            if (!$errors) {
                $post['status'] = 'Pending';
                $post['purchase_total'] = $this->money($post, 'purchase_base') + $this->money($post, 'purchase_gst');
                $post['selling_total'] = $this->money($post, 'selling_base') + $this->money($post, 'selling_gst');
                $service = $this->cleanService($post); $service['project_id'] = $id;
                try {
                    $this->miceApi('save_service', $service);
                    $this->flashMessenger()->addSuccessMessage('Service record and linked booking added successfully.');
                    return $this->redirect()->toRoute('taxivaxi-mice-view', array('id' => $id));
                } catch (\Exception $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }
        return $this->page('service-form', array('project' => $project, 'errors' => $errors, 'formData' => $post, 'masters' => $this->miceApi('masters', array('client_admin_id'=>(int)$project['client_admin_id'], 'master_scope'=>'employees'))));
    }

    public function deleteAction()
    {
        if ($r = $this->requireLogin()) return $r;
        if ($this->getRequest()->isPost() && $this->validCsrf()) {
            $this->miceApi('archive_project', array('id' => (int) $this->params()->fromRoute('id')));
            $this->flashMessenger()->addSuccessMessage('MICE project archived.');
        }
        return $this->redirect()->toRoute('taxivaxi-mice-projects');
    }

    public function packagesAction()
    {
        if ($r = $this->requireLogin()) return $r;
        $search = trim($this->params()->fromQuery('search', ''));
        return $this->page('packages', array(
            'packages' => $this->miceApi('packages', array('search' => $search)),
            'search' => $search
        ));
    }

    public function createPackageAction()
    {
        if ($r = $this->requireLogin()) return $r;
        return $this->packageForm();
    }

    public function editPackageAction()
    {
        if ($r = $this->requireLogin()) return $r;
        return $this->packageForm((int) $this->params()->fromRoute('id'));
    }

    public function deletePackageAction()
    {
        if ($r = $this->requireLogin()) return $r;
        if ($this->getRequest()->isPost() && $this->validCsrf()) {
            $this->miceApi('delete_package', array('id' => (int) $this->params()->fromRoute('id')));
            $this->flashMessenger()->addSuccessMessage('Package deleted successfully.');
        }
        return $this->redirect()->toRoute('taxivaxi-mice-packages');
    }

    private function packageForm($id = null)
    {
        $errors = array();
        $package = $id ? $this->miceApi('package', array('id' => $id)) : array();
        if ($id && !$package) return $this->redirect()->toRoute('taxivaxi-mice-packages');

        if ($this->getRequest()->isPost()) {
            $post = $this->getRequest()->getPost()->toArray();
            if (!$this->validCsrf()) $errors[] = 'Your form token expired. Please try again.';
            $packageName = trim(isset($post['package_name']) ? $post['package_name'] : '');
            $description = trim(isset($post['description']) ? $post['description'] : '');
            $stateId = (int) (isset($post['state_id']) ? $post['state_id'] : 0);
            $cityId = (int) (isset($post['city_id']) ? $post['city_id'] : 0);
            $priceRaw = trim(isset($post['products_price']) ? $post['products_price'] : '');

            if ($packageName === '') $errors[] = 'Package Name is required.';
            if (trim(strip_tags($description)) === '') $errors[] = 'Description is required.';
            if ($stateId <= 0) $errors[] = 'State is required.';
            if ($cityId <= 0) $errors[] = 'City is required.';
            if ($priceRaw === '' || !is_numeric($priceRaw) || (float) $priceRaw < 0) $errors[] = 'Valid Products Price is required.';

            $imagePath = isset($package['image_path']) ? $package['image_path'] : '';
            $uploadedImage = $this->uploadPackageImage($errors, !$id && $imagePath === '');
            if ($uploadedImage !== '') $imagePath = $uploadedImage;

            if (!$errors) {
                try {
                    $this->miceApi('save_package', array(
                        'id' => (int) $id,
                        'package_name' => $packageName,
                        'description' => $description,
                        'state_id' => $stateId,
                        'city_id' => $cityId,
                        'products_price' => round((float) $priceRaw, 2),
                        'image_path' => $imagePath,
                    ));
                    $this->flashMessenger()->addSuccessMessage($id ? 'Package updated successfully.' : 'Package added successfully.');
                    return $this->redirect()->toRoute('taxivaxi-mice-packages');
                } catch (\Exception $e) {
                    $errors[] = $e->getMessage();
                }
            }
            $package = array_merge((array) $package, $post, array('image_path' => $imagePath));
        }

        $selectedStateId = (int) (isset($package['state_id']) ? $package['state_id'] : 0);
        $masters = $this->miceApi('package_masters', array('state_id' => $selectedStateId));
        return $this->page('package-form', array(
            'package' => $package,
            'errors' => $errors,
            'editing' => (bool) $id,
            'states' => isset($masters['states']) ? $masters['states'] : array(),
            'cities' => isset($masters['cities']) ? $masters['cities'] : array(),
        ));
    }

    private function uploadPackageImage(array &$errors, $required)
    {
        $file = isset($_FILES['image']) ? $_FILES['image'] : null;
        if (!$file || empty($file['tmp_name']) || (isset($file['error']) && (int) $file['error'] === UPLOAD_ERR_NO_FILE)) {
            if ($required) $errors[] = 'Package Image is required.';
            return '';
        }
        if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Unable to upload Package Image. Please try again.';
            return '';
        }
        $ext = strtolower(pathinfo(isset($file['name']) ? $file['name'] : '', PATHINFO_EXTENSION));
        if (!in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'), true)) {
            $errors[] = 'Image must be JPG, JPEG, PNG, GIF or WEBP.';
            return '';
        }
        if (isset($file['size']) && (int) $file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Package Image size must be under 5 MB.';
            return '';
        }
        $mimeMap = array(
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        );
        $filename = 'pkg_' . time() . '_' . bin2hex(openssl_random_pseudo_bytes(3)) . '.' . $ext;
        $directoryName = 'mice_packages/' . date('Y') . '/' . date('m') . '/' . date('d');
        $bucket = 'aws-taxivaxi-bucket';

        $uploadedUrl = $this->uploadFileAmazonS3($file['tmp_name'], $filename, $directoryName, $bucket, $errors, $mimeMap[$ext]);
        if (!$uploadedUrl || $uploadedUrl === 'fail') {
            if (!$errors) $errors[] = 'Failed to upload Package Image to AWS S3.';
            return '';
        }
        return $uploadedUrl;
    }

    private function uploadFileAmazonS3($post_temp_name, $post_name, $directory_name, $bucket, array &$errors = array(), $contentType = 'application/octet-stream')
    {
        $key = $directory_name . '/' . $post_name;
        if (class_exists(S3Client::class) && class_exists('JmesPath\\Env')) {
            $source = null;
            try {
                $s3Client = new S3Client([
                    'region' => AMAZON_REGION,
                    'version' => AMAZON_VERSION,
                    'credentials' => [
                        'key' => AMAZON_KEY,
                        'secret' => AMAZON_SECRET,
                    ]
                ]);

                $source = fopen($post_temp_name, 'rb');
                if (!$source) {
                    $errors[] = 'Unable to read uploaded image file.';
                    return 'fail';
                }

                $uploader = new ObjectUploader($s3Client, $bucket, $key, $source);

                do {
                    try {
                        $result = $uploader->upload();
                        if (isset($result['@metadata']['statusCode']) && (string) $result['@metadata']['statusCode'] === '200' && !empty($result['ObjectURL'])) {
                            fclose($source);
                            $source = null;
                            return $result['ObjectURL'];
                        }
                    } catch (MultipartUploadException $e) {
                        rewind($source);
                        $uploader = new MultipartUploader($s3Client, $source, [
                            'state' => $e->getState(),
                        ]);
                    }
                } while (!isset($result));

                if (is_resource($source)) fclose($source);
                return 'fail';
            } catch (\Throwable $e) {
                if (is_resource($source)) fclose($source);
                $errors[] = 'AWS S3 Upload Error: ' . $e->getMessage();
                return 'fail';
            }
        }

        return $this->uploadFileS3SigV4($post_temp_name, $bucket, $key, AMAZON_REGION, AMAZON_KEY, AMAZON_SECRET, $contentType, $errors);
    }

    private function uploadFileS3SigV4($filePath, $bucket, $key, $region, $accessKey, $secretKey, $contentType, array &$errors = array())
    {
        $body = @file_get_contents($filePath);
        if ($body === false) {
            $errors[] = 'Unable to read uploaded image file.';
            return 'fail';
        }
        $host = $bucket . '.s3.' . $region . '.amazonaws.com';
        $uri = '/' . str_replace('%2F', '/', rawurlencode($key));
        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $payloadHash = hash('sha256', $body);

        $canonicalHeaders = "content-type:{$contentType}\nhost:{$host}\nx-amz-content-sha256:{$payloadHash}\nx-amz-date:{$amzDate}\n";
        $signedHeaders = 'content-type;host;x-amz-content-sha256;x-amz-date';
        $canonicalRequest = "PUT\n{$uri}\n\n{$canonicalHeaders}\n{$signedHeaders}\n{$payloadHash}";

        $algorithm = 'AWS4-HMAC-SHA256';
        $credentialScope = "{$dateStamp}/{$region}/s3/aws4_request";
        $stringToSign = "{$algorithm}\n{$amzDate}\n{$credentialScope}\n" . hash('sha256', $canonicalRequest);

        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $secretKey, true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', 's3', $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        $signature = hash_hmac('sha256', $stringToSign, $kSigning);

        $authHeader = "{$algorithm} Credential={$accessKey}/{$credentialScope}, SignedHeaders={$signedHeaders}, Signature={$signature}";
        $url = "https://{$host}{$uri}";

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_HTTPHEADER => array(
                "Content-Type: {$contentType}",
                "Host: {$host}",
                "x-amz-content-sha256: {$payloadHash}",
                "x-amz-date: {$amzDate}",
                "Authorization: {$authHeader}",
            ),
        ));
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);
        if ($code === 200) {
            return $url;
        }
        $errors[] = 'AWS S3 Upload Error: ' . ($curlErr !== '' ? $curlErr : 'HTTP ' . $code);
        return 'fail';
    }

    private function projectForm($id = null)
    {
        $errors = array();
        try {
            $project = $id ? $this->miceApi('project', array('id' => $id)) : array();
            $masters = $this->miceApi('masters');
        } catch (\Exception $e) {
            $project = array();
            $masters = array('clients'=>array(),'events'=>array(),'cities'=>array(),'taxi_types'=>array(),'assessment_codes'=>array(),'spocs'=>array(),'employees'=>array(),'billing_entities'=>array());
            $errors[] = $e->getMessage();
        }
        if ($id && !$project) return $this->redirect()->toRoute('taxivaxi-mice-projects');
        if ($this->getRequest()->isPost()) {
            $post = $this->getRequest()->getPost()->toArray();
            if (!$this->validCsrf()) $errors[] = 'Your form token expired. Please try again.';
            if (!empty($post['event_id']) && strpos((string)$post['event_id'], 'new:') === 0 && !$errors) {
                try {
                    $createdEvent = $this->miceApi('create_event', array(
                        'client_admin_id' => isset($post['client_admin_id']) ? $post['client_admin_id'] : 0,
                        'city_id' => isset($post['city_id']) ? $post['city_id'] : 0,
                        'event_name' => trim(substr($post['event_id'], 4)),
                        'venue' => isset($post['venue']) ? $post['venue'] : '',
                        'start_date' => isset($post['start_date']) ? $post['start_date'] : '',
                        'end_date' => isset($post['end_date']) ? $post['end_date'] : ''
                    ));
                    $post['event_id'] = (int)$createdEvent['id'];
                    $post['event_name'] = $createdEvent['event_name'];
                } catch (\Exception $e) { $errors[] = $e->getMessage(); }
            }
            if (empty($post['event_id'])) $errors[] = 'Event is required.';
            if (empty($post['client_admin_id'])) $errors[] = 'Client is required.';
            if (empty($post['spoc_id'])) $errors[] = 'SPOC is required.';
            if (empty($post['employee_ids']) || !is_array($post['employee_ids'])) $errors[] = 'Select at least one employee / traveller.';
            if (empty($post['city_id'])) $errors[] = 'City is required.';
            if (trim(isset($post['assessment_code']) ? $post['assessment_code'] : '') === '') $errors[] = 'Assessment / Project code is required.';
            if (empty($post['services']) || !is_array($post['services'])) $errors[] = 'Select at least one service.';
            if (trim(isset($post['event_name']) ? $post['event_name'] : '') === '') $errors[] = 'Event name is required.';
            if (trim(isset($post['client_name']) ? $post['client_name'] : '') === '') $errors[] = 'Client name is required.';
            if (!empty($post['start_date']) && !empty($post['end_date']) && $post['end_date'] < $post['start_date']) $errors[] = 'End date cannot be before start date.';
            if (!$errors) {
                $savedId = 0;
                try {
                    $projectData = $this->cleanProject($post, $id);
                    $projectData['id'] = (int) $id;
                    $savedId = (int) $this->miceApi('save_project', $projectData);
                    $bookingCount = $this->saveInlineBookings($savedId, isset($post['service_bookings']) ? $post['service_bookings'] : array());
                    $this->flashMessenger()->addSuccessMessage($id ? 'MICE project updated successfully.' : 'MICE project created successfully.');
                    if ($bookingCount) $this->flashMessenger()->addSuccessMessage($bookingCount.' service booking(s) added successfully.');
                    return $this->redirect()->toRoute('taxivaxi-mice-view', array('id' => $savedId));
                } catch (\Exception $e) {
                    if (!$id && $savedId > 0) {
                        try {
                            $this->miceApi('rollback_project', array('id' => $savedId));
                        } catch (\Exception $ignored) {
                        }
                    }
                    $errors[] = $e->getMessage();
                }
            }
            $project = array_merge((array) $project, $post);
        }
        return $this->page('project-form', array('project' => $project, 'errors' => $errors, 'editing' => (bool) $id, 'masters' => $masters));
    }

    private function cleanProject(array $p, $id)
    {
        $statuses = array('Draft','Proposal','Confirmed','In Progress','Completed','Cancelled');
        $categories = array('MICE Group','Bulk Hotel','Individual (FIT)');
        $allowedServices = array('Hotel','Flight','Taxi','Train','Bus','Land Package','Visa','Insurance','Tour Manager');
        $selectedServices = isset($p['services']) && is_array($p['services']) ? array_values(array_intersect($allowedServices, $p['services'])) : array();
        return array(
            'event_id' => max(0, (int) (isset($p['event_id']) ? $p['event_id'] : 0)),
            'client_admin_id' => max(0, (int) (isset($p['client_admin_id']) ? $p['client_admin_id'] : 0)),
            'spoc_id' => max(0, (int) (isset($p['spoc_id']) ? $p['spoc_id'] : 0)),
            'billing_entity_id' => max(0, (int) (isset($p['billing_entity_id']) ? $p['billing_entity_id'] : 0)),
            'employee_count' => count(isset($p['employee_ids']) && is_array($p['employee_ids']) ? $p['employee_ids'] : array()),
            'employee_ids' => json_encode(array_values(array_map('intval', isset($p['employee_ids']) && is_array($p['employee_ids']) ? $p['employee_ids'] : array()))),
            'city_id' => max(0, (int) (isset($p['city_id']) ? $p['city_id'] : 0)),
            'assessment_code' => trim(isset($p['assessment_code']) ? $p['assessment_code'] : ''),
            'trip_code' => trim(isset($p['trip_code']) ? $p['trip_code'] : '') ?: ($id ? 'MICE-'.$id : 'MICE-'.date('ymd-His')),
            'event_name' => trim($p['event_name']), 'client_name' => trim($p['client_name']),
            'category' => in_array(isset($p['category']) ? $p['category'] : '', $categories, true) ? $p['category'] : 'MICE Group',
            'selected_services' => json_encode($selectedServices),
            'status' => in_array(isset($p['status']) ? $p['status'] : '', $statuses, true) ? $p['status'] : 'Draft',
            'vendor_name' => '',
            'booking_reason' => trim(isset($p['booking_reason']) ? $p['booking_reason'] : ''),
            'booking_date' => $this->dateValue($p, 'booking_date') ?: date('Y-m-d'),
            'booking_time' => trim(isset($p['booking_time']) ? $p['booking_time'] : '') ?: date('H:i'),
            'city' => trim(isset($p['city']) ? $p['city'] : ''), 'venue' => trim(isset($p['venue']) ? $p['venue'] : ''),
            'start_date' => $this->dateValue($p, 'start_date'), 'end_date' => $this->dateValue($p, 'end_date'),
            'participants' => max(0, (int) (isset($p['participants']) ? $p['participants'] : 0)),
            'estimated_cost' => $this->money($p, 'estimated_cost'), 'quoted_amount' => $this->money($p, 'quoted_amount'),
            'notes' => trim(isset($p['notes']) ? $p['notes'] : '')
        );
    }

    private function cleanService(array $p)
    {
        $fields = array('service_type','booking_reference','status','vendor_name','service_date','description','purchase_base','purchase_gst','purchase_total','selling_base','selling_gst','selling_total');
        $out = array(); foreach ($fields as $f) $out[$f] = trim(isset($p[$f]) ? $p[$f] : '');
        $out['payload_json'] = json_encode(isset($p['details']) && is_array($p['details']) ? $p['details'] : array(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $out;
    }

    private function saveInlineBookings($projectId, $bookings)
    {
        if (!is_array($bookings)) return 0;
        $allowed = array('Hotel','Flight','Taxi','Train','Bus','Land Package','Visa','Insurance','Tour Manager');
        $saved = 0;
        foreach ($bookings as $serviceType => $rows) {
            if (!in_array($serviceType, $allowed, true) || !is_array($rows)) continue;
            foreach ($rows as $row) {
                if (!is_array($row)) continue;
                $details = isset($row['details']) && is_array($row['details']) ? $row['details'] : array();
                $hasData = false;
                foreach ($details as $value) { if (is_array($value) ? count(array_filter($value)) : trim((string)$value) !== '') { $hasData = true; break; } }
                if (!$hasData) continue;
                $row['service_type'] = $serviceType;
                $row['status'] = !empty($row['status']) ? $row['status'] : 'Pending';
                $row['purchase_total'] = $this->money($row, 'purchase_base') + $this->money($row, 'purchase_gst');
                $row['selling_total'] = $this->money($row, 'selling_base') + $this->money($row, 'selling_gst');
                $service = $this->cleanService($row); $service['project_id'] = (int)$projectId;
                $this->miceApi('save_service', $service); $saved++;
            }
        }
        return $saved;
    }

    private function page($template, array $vars = array())
    {
        $vars['csrfToken'] = $this->csrfToken();
        $vars['successMessages'] = $this->flashMessenger()->getSuccessMessages();
        $view = new ViewModel($vars);
        $view->setTemplate('businesstaxivaxi/businesstaxivaxi/mice/'.$template.'.phtml'); return $view;
    }

    private function miceApi($operation, array $data = array())
    {
        $https = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
        $scheme = $https ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
        $url = $scheme . '://' . $host . '/api/mice/portal';
        $payload = array_merge($data, array(
            'access_token' => $_SESSION['access_token_business_taxivaxi'],
            'operation' => $operation,
        ));
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 45);
        $body = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false) throw new \RuntimeException('MICE API connection failed: ' . $error);
        $json = json_decode($body, true);
        if (!is_array($json)) {
            $details = trim(preg_replace('/\s+/', ' ', strip_tags((string) $body)));
            if (strlen($details) > 500) $details = substr($details, 0, 500) . '...';
            throw new \RuntimeException('MICE API returned an invalid response (HTTP ' . $status . ')' . ($details !== '' ? ': ' . $details : '.'));
        }
        if (empty($json['success']) || $json['success'] !== '1') throw new \RuntimeException(isset($json['error']) ? $json['error'] : 'MICE API request failed.');
        return isset($json['response']['data']) ? $json['response']['data'] : null;
    }
    private function requireLogin() { return empty($_SESSION['access_token_business_taxivaxi']) ? $this->redirect()->toRoute('get-businesstaxivaxi-login') : null; }
    private function agentId() { return (int) (isset($_SESSION['taxivaxi_user_id']) ? $_SESSION['taxivaxi_user_id'] : 0); }
    private function canViewAll() { return !empty($_SESSION['is_super_admin']) || !empty($_SESSION['is_account_admin']); }
    private function money(array $p, $key) { return max(0, round((float) (isset($p[$key]) ? $p[$key] : 0), 2)); }
    private function dateValue(array $p, $key) { return !empty($p[$key]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $p[$key]) ? $p[$key] : null; }
    private function csrfToken() { if (empty($_SESSION['mice_csrf'])) $_SESSION['mice_csrf'] = bin2hex(openssl_random_pseudo_bytes(24)); return $_SESSION['mice_csrf']; }
    private function validCsrf() { return isset($_POST['csrf_token']) && hash_equals($this->csrfToken(), (string) $_POST['csrf_token']); }
}
