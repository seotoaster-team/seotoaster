<?php
/**
 * Users.php
 * @author Pavel Kovalyov <pavlo.kovalyov@gmail.com>
 */

class Api_Toaster_Users extends Api_Service_Abstract
{

    /**
     * @var Helpers_Action_Session
     */
    private $_sessionHelper;

    /**
     * @var array Access Control List
     */
    protected $_accessList = array(
        Tools_Security_Acl::ROLE_SUPERADMIN => array(
            'allow' => array('get', 'post', 'put', 'delete')
        ),
        Tools_Security_Acl::ROLE_ADMIN => array(
            'allow' => array('get', 'post', 'put', 'delete')
        ),
        Tools_Security_Acl::ROLE_MEMBER => array(
            'allow' => array('get', 'put', 'delete')
        ),
        Tools_Security_Acl::ROLE_USER => array(
            'allow' => array('get', 'put')
        ),
        // TODO: Think about interaction with roles for shopping
        Tools_Security_Acl::ROLE_GUEST => array(
            'allow' => array('get', 'put')
        )
    );

    public function init()
    {
        parent::init();
        $this->_sessionHelper = Zend_Controller_Action_HelperBroker::getExistingHelper('session');
        $acl = $this->getAcl();
    }


    /**
     * The get action handles GET requests and receives an 'id' parameter; it
     * should respond with the server resource state of the resource identified
     * by the 'id' value.
     */
    public function getAction()
    {
        // TODO: Implement getAction() method.
    }

    /**
     * The post action handles POST requests; it should accept and digest a
     * POSTed resource representation and persist the resource state.
     */
    public function postAction()
    {
        // TODO: Implement postAction() method.
    }

    /**
     * The put action handles PUT requests and receives an 'id' parameter; it
     * should update the server resource state of the resource identified by
     * the 'id' value.
     */
    public function putAction()
    {
        $id = intval(filter_var($this->_request->getParam('id'), FILTER_VALIDATE_INT));
        $data = json_decode($this->_request->getRawBody(), true);

        if ($id && !empty($data)) {
            if (!Tools_Security_Acl::isAllowed(
                    Tools_Security_Acl::RESOURCE_USERS
                ) && $id !== $this->_sessionHelper->getCurrentUser()->getId()
            ) {
                $this->_error(self::REST_STATUS_FORBIDDEN);
            }

            $user = Application_Model_Mappers_UserMapper::getInstance()->find($id);

            if ($user instanceof Application_Model_Models_User) {

                Application_Model_Mappers_UserMapper::getInstance()->loadUserAttributes($user);

                if (isset($data['mobilePhone'])) {
                    $data['mobilePhone'] = preg_replace('~[^\d]~ui', '', $data['mobilePhone']);
                }

                if (isset($data['mobileCountryCode'])) {
                    if (!empty($data['mobileCountryCode'])) {
                        $mobileCountryPhoneCode = Zend_Locale::getTranslation($data['mobileCountryCode'],
                            'phoneToTerritory');
                        $data['mobileCountryCodeValue'] = '+' . $mobileCountryPhoneCode;
                    } else {
                        $data['mobileCountryCodeValue'] = null;
                    }
                }

                if (isset($data['desktopPhone'])) {
                    $data['desktopPhone'] = preg_replace('~[^\d]~ui', '', $data['desktopPhone']);
                }

                if (isset($data['desktopCountryCode'])) {
                    if (!empty($data['desktopCountryCode'])) {
                        $mobileCountryPhoneCode = Zend_Locale::getTranslation($data['desktopCountryCode'],
                            'phoneToTerritory');
                        $data['desktopCountryCodeValue'] = '+' . $mobileCountryPhoneCode;
                    } else {
                        $data['desktopCountryCodeValue'] = null;
                    }
                }

                $currentUser = $this->_sessionHelper->getCurrentUser();

                $canChangeRole = $currentUser && in_array($currentUser->getRoleId(), array(
                        Tools_Security_Acl::ROLE_ADMIN,
                        Tools_Security_Acl::ROLE_SUPERADMIN
                    ), true);

                $originalRoleId = $user->getRoleId();

                foreach ($data as $attribute => $value) {
                    $setter = 'set' . ucfirst(strtolower($attribute));

                    if (strcasecmp($setter, 'setId') === 0) {
                        continue;
                    }

                    if (strcasecmp($setter, 'setRoleId') === 0) {
                        if (!$canChangeRole) {
                            continue;
                        }

                        if ($currentUser->getRoleId() === Tools_Security_Acl::ROLE_ADMIN) {
                            if ($value === Tools_Security_Acl::ROLE_SUPERADMIN) {
                                continue;
                            }

                            if ($originalRoleId === Tools_Security_Acl::ROLE_SUPERADMIN) {
                                continue;
                            }
                        }
                    }

                    if (method_exists($user, $setter)) {
                        $user->$setter($value);
                    } else {
                        $user->setAttribute($attribute, $value);
                    }
                }

                if (!$canChangeRole) {
                    $user->setRoleId($originalRoleId);
                }

                $user->setPassword(false);
                Application_Model_Mappers_UserMapper::getInstance()->save($user);
                $mailWatchdog = new Tools_Mail_Watchdog(array(
                    'trigger'  => Tools_Mail_SystemMailWatchdog::TRIGGER_USERCHANGEATTR,
                ));
                $mailWatchdog->notify($user);
                return array('status' => 'ok');
            }
        }
    }

    /**
     * The delete action handles DELETE requests and receives an 'id'
     * parameter; it should update the server resource state of the resource
     * identified by the 'id' value.
     */
    public function deleteAction()
    {
        // TODO: Implement deleteAction() method.
    }

}