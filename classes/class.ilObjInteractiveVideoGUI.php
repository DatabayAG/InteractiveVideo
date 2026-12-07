<?php
/* Copyright (c) 1998-2015 ILIAS open source, Extended GPL, see docs/LICENSE */

use ILIAS\HTTP\Services;
use ILIAS\DI\Container;
use ILIAS\Refinery\ConstraintViolationException;
use ILIAS\UI\Component\Input\Container\Form\Standard;

/**
 * Class ilObjInteractiveVideoGUI
 * @author               Nadia Ahmad <nahmad@databay.de>
 * @ilCtrl_isCalledBy    ilObjInteractiveVideoGUI: ilRepositoryGUI, ilAdministrationGUI, ilObjPluginDispatchGUI, ilLMEditorGUI
 * @ilCtrl_Calls         ilObjInteractiveVideoGUI: ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilRepositorySearchGUI, ilPublicUserProfileGUI, ilCommonActionDispatcherGUI, ilMDEditorGUI
 * @ilCtrl_Calls         ilObjInteractiveVideoGUI: ilInteractiveVideoLearningProgressGUI
 * @ilCtrl_Calls         ilObjInteractiveVideoGUI: ilPropertyFormGUI
 * @ilCtrl_Calls         ilObjInteractiveVideoGUI: ilInteractiveVideoExportGUI
 * @ilCtrl_Calls         ilObjInteractiveVideoGUI: ilLearningProgressGUI
 */
class ilObjInteractiveVideoGUI extends ilObjectPluginGUI implements ilDesktopItemHandling
{
    private const ACTION_PARAMETER_TOKEN = 'tid_id';
    private const ACTION_ALL_TOKEN = 'ALL_OBJECTS';
    private int $parent_obj_id;
    private string $parent_obj_type;
    /** @var ilCtrl */
    public const PATH = 'Customizing/global/plugins/Services/Repository/RepositoryObject/InteractiveVideo/';
	/** @var ilCtrl */
    protected ilCtrl $ctrl;

	/** @var ilObjInteractiveVideo|null $object */
				protected ?ilObject $object = null;

	/** @var $objComment ilObjComment */
	public $objComment;

	/** @var ilPlugin|null */
    protected ?ilPlugin $plugin = null;

    protected Services $http;

    public function __construct(
        int $a_ref_id = 0,
        int $a_id_type = self::REPOSITORY_NODE_ID,
        int $a_parent_node_id = 0
    ) {
        /** @var Container $DIC */
        global $DIC;
        $this->http = $DIC->http();
        $this->parent_obj_id =  ilObject::_lookupObjId($a_ref_id);
        $this->parent_obj_type = ilObject::_lookupType($this->parent_obj_id);
        parent::__construct($a_ref_id, $a_id_type, $a_parent_node_id);
    }
	protected function appendImageUploadForm(ilInteractiveVideoPlugin $plugin, ilPropertyFormGUI $form): void
	{
		$image_upload  = new ilInteractiveVideoPreviewPicker($plugin->txt('question_image'), 'question_image');

        $post = $this->http->wrapper()->post();
        $get = $this->http->wrapper()->query();
        if($post->has('comment_id') || $get->has('comment_id')) {
            $comment_id = $post->retrieve('comment_id', $this->refinery->kindlyTo()->int());
            if($comment_id === 0) {
                $comment_id = $get->retrieve('comment_id', $this->refinery->kindlyTo()->int());
            }
        }


        if($comment_id > 0)
		{
			if($comment_id != 0)
			{
				$question_data = $this->object->getQuestionDataById((int)$comment_id);
				if(array_key_exists('question_data', $question_data) && array_key_exists('question_image', $question_data['question_data']) )
				{
					$image_upload->setValue($question_data['question_data']['question_image']);
					$image_upload->setImage($question_data['question_data']['question_image']);
				}
			}
		}
		$factory = new ilInteractiveVideoSourceFactory();
		$source = $factory->getVideoSourceObject($this->object->getSourceId());
		if($source->isFileBased())
		{
			$image_upload->setPathToVideo($source->getPath($this->object->getId()));
		}
		else
		{
			$image_upload->setCanExtractImages(false);
		}

		$form->addItem($image_upload);
	}

	/**
	 * Functions that must be overwritten
	 */
    public function getType(): string
	{
		return 'xvid';
	}

	/**
	 * Cmd that will be redirected to after creation of a new object.
	 */
    public function getAfterCreationCmd(): string
	{
		return 'editProperties';
	}

	/**
	 * @return string
	 */
    public function getStandardCmd(): string
	{
		return 'showContent';
	}

    public function executeCommand() : void
    {
        $next_class = $this->ctrl->getNextClass();
        try {
            switch ($next_class) {
                case "ilinfoscreengui":
                    if (!$this->ctrl->isAsynch()) {
                        $this->initHeader();
                        $this->setTabs();
                    }
                    $this->checkPermission("visible");
                    $this->infoScreen();    // forwards command
                    $this->tpl->printToStdout();
                    break;
                case 'ilpermissiongui':
                    $this->initHeader(false);
                    parent::executeCommand();
                    break;
                default:
                    parent::executeCommand();
                    }
        } catch (ilException $e) {}

        $this->tpl->loadStandardTemplate();
    }
	/**
	 * @param string $cmd
	 * @throws ilException
	 */
    public function performCommand(string $cmd): void
	{
		/**
		 * @var $ilTabs ilTabsGUI
		 * @var $tpl    ilTemplate
		 */
		global $ilTabs;
		$this->setTitleAndDescription();

		$this->lng->loadLanguageModule('trac');

		$next_class = $this->ctrl->getNextClass($this);
		switch($next_class)
		{
			case 'ilmdeditorgui':
				$this->checkPermission('write');
				$md_gui = new ilMDEditorGUI($this->object->getId(), 0, $this->object->getType());
				$md_gui->addObserver($this->object, 'MDUpdateListener', 'General');
				$ilTabs->setTabActive('meta_data');
				$this->ctrl->forwardCommand($md_gui);
				break;

			case 'ilpropertyformgui':
				$form = $this->initQuestionForm();
				$this->ctrl->forwardCommand($form);
				break;

			case 'ilinteractivevideolearningprogressgui':
				$ilTabs->setTabActive('learning_progress');
				$lp_gui = new ilInteractiveVideoLearningProgressGUI($this, $this->object);
				$this->ctrl->forwardCommand($lp_gui);
				break;

			case 'ilpublicuserprofilegui':
                $get = $this->http->wrapper()->query();
                if($get->has('user')){
                    $user_id = $get->retrieve('user', $this->refinery->kindlyTo()->int());
                    $profile_gui = new ilPublicUserProfileGUI($user_id);
                    $profile_gui->setBackUrl($this->ctrl->getLinkTarget($this, 'showContent'));
                    $this->tpl->setContent($this->ctrl->forwardCommand($profile_gui));
                }
				break;

			case 'ilcommonactiondispatchergui':
				$gui = ilCommonActionDispatcherGUI::getInstanceFromAjaxCall();
				$this->ctrl->forwardCommand($gui);
				break;
			case "ilinteractivevideoexportgui":
				$this->checkPermission('write');
				$ilTabs->setTabActive('export');
				$exp_gui = new ilInteractiveVideoExportGUI($this);
                $exp_gui->buildExportTableGUI();
				$exp_gui->addFormat('xml', $this->lng->txt('export'));
				$this->ctrl->forwardCommand($exp_gui);
				break;

			default:
                global $DIC;
                $render_default = true;
                $action_parameter_token = 'tid_id';
                $parameter = 'tid_table_action';
                $query = $DIC->http()->wrapper()->query();
                if ($query->has($parameter)) {
                    $action = $query->retrieve($parameter, $DIC->refinery()->kindlyTo()->string());
                    if($action !== null) {
                        switch($action)
                        {
                            case 'iv_remove_user_result':
                                $this->confirmDeleteUserResults();
                                $render_default = false;
                                break;
                            case 'iv_remove_question_result':
                                $this->confirmDeleteQuestionsResults();
                                $render_default = false;
                                break;
                            case 'editMyComment':
                                $this->editMyCommentsWrapper();
                                $render_default = false;
                                break;
                            case 'editComment':
                                $this->editCommentWrapper();
                                $render_default = false;
                                break;
                            case 'deleteComment':
                                $this->confirmDeleteComment();
                                $render_default = false;
                                break;
                        }
                    }
                }
				switch($cmd)
				{
					case 'showLPUserDetails':
					case 'showLPSummary':
					case 'showLPUsers':
					case 'saveLearningProgressSettings':
					case 'showLPSettings':
					case 'editUser':
					case 'updateLPUsers':
						$ilTabs->setTabActive('learning_progress');
						$lp_gui = new ilInteractiveVideoLearningProgressGUI($this, $this->object);
						$this->ctrl->forwardCommand($lp_gui);
						break;

					case 'showTutorInsertForm':
						$this->checkPermission('write');
						$cmd = $_POST['cmd'];
						if(method_exists($this, $cmd))
						{
							$this->$cmd();
						}
						else {
                            $this->editComments();
                        }
						break;

					case 'updateProperties':
					case 'editProperties':
					case 'addSubtitle':
					case 'postAddSubtitle':
					case 'confirmDeleteComment':
					case 'confirmRemoveSubtitle':
					case 'editComments':
				    case 'editQuestion':
					case 'confirmUpdateQuestion':
					case 'updateQuestion':
				    case 'insertQuestion':
                    case 'completeCsvExport':
                    case 'removeSubtitle ':
                    case 'selectSource ':
                    case 'showResults':
                    $this->checkPermission('write');
                    if ($render_default) {
                        $this->$cmd();
                        break;
                    }

					case 'redrawHeaderAction':
					case 'addToDesk':
					case 'removeFromDesk':
					case 'showContent':
						if(in_array($cmd, ['addToDesk', 'removeFromDesk']))
						{
							$cmd .= 'Object';
						}
						$this->checkPermission('read');
                        if ($render_default) {
                            $this->$cmd();
                            break;
                        }
					case 'getQuestionPerAjax':
					case 'insertTutorCommentAjax':
					case 'postAnswerPerAjax':
                    case 'deleteComment':
						$this->checkPermission('read');
                        if ($render_default) {
                            $this->$cmd();
                            break;
                        }
					default:
                        $get = $this->http->wrapper()->query();
						if($cmd !== 'update' && method_exists($this, $cmd))
						{
							$this->checkPermission('read');
                            if ($render_default) {
                                $this->$cmd();
                                break;
                            }
						}
						elseif($get->has('xvid_plugin_ctrl'))
						{
                                $xvid_plugin_ctrl = $get->retrieve('xvid_plugin_ctrl', $this->refinery->kindlyTo()->string());
                                $xvid_plugin_ctrl = ilInteractiveVideoPlugin::stripSlashesWrapping($xvid_plugin_ctrl);
                                $dir = ltrim($xvid_plugin_ctrl,'il');
                                $dir = rtrim($dir,'GUI');
                                $path = 'Customizing/global/plugins/Services/Repository/RepositoryObject/InteractiveVideo/VideoSources/plugin/' . $dir . '/class.' . $xvid_plugin_ctrl . '.php';
                                if(file_exists($path)){
                                    global $DIC;
                                    $class = new $xvid_plugin_ctrl($DIC);
                                    if(method_exists($class, $cmd))
                                    {
                                        $class->{$cmd}();
                                    }
                                }
                                else {
                                    throw new ilException(sprintf("Unsupported plugin command %s ind %s", $cmd, __METHOD__));
                                }
						} else {
                            $this->$cmd();
                        }
						break;
				}
				break;
		}

		$this->addHeaderAction();
	}
    protected function initHeader(bool $render_locator = true) : void
    {
        if ($render_locator) {
            $this->setLocator();
        }

        $this->tpl->setTitleIcon(ilObjInteractiveVideo::_getIcon($this->object_id));
        $this->tpl->setTitle($this->object->getTitle());
        $this->tpl->setDescription($this->object->getDescription());

        if (!$this->object->isOnline()) {
            $list_gui = ilObjectListGUIFactory::_getListGUIByType('xvid');
            $this->tpl->setAlertProperties($list_gui->getAlertProperties());
        }

        $this->tpl->setPermanentLink('xvid', (int) $_GET['ref_id']);
    }
    public function ajaxCallPluginHelper() {
        $xvid_ctrl = '';
        $xvid_function = '';

        $get = $this->http->wrapper()->query();
        if($get->has('xvid_plugin_ctrl')){
            $xvid_ctrl = $get->retrieve('xvid_plugin_ctrl', $this->refinery->kindlyTo()->string());
            $xvid_ctrl = new $xvid_ctrl();
        }
        if($get->has('xvid_plugin_function')){
            $xvid_function = $get->retrieve('xvid_plugin_function', $this->refinery->kindlyTo()->string());
        }

        if($xvid_ctrl !== '' && $xvid_function !== '' && method_exists($xvid_ctrl, $xvid_function)) {
            $xvid_ctrl->$xvid_function();
        }
    }

    /**
     * @throws ilCtrlException
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
	public function showContent(): void
	{
		global $tpl, $ilTabs;
		$ilTabs->activateTab('content');

		$video_tpl = $this->buildContentTemplate();

		$tpl->setContent($video_tpl->get());
        $tpl->setPermanentLink(ilInteractiveVideoPlugin::PLUGIN_ID, $this->ref_id);
	}

    /**
     * @param bool $light_version
     * @return string
     * @throws ilCtrlException
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
	public function getContentAsString(bool $light_version = false): string
	{
		$video_tpl = $this->buildContentTemplate($light_version);
		return $video_tpl->get();
	}

    /**
     * @param bool $light_version
     * @return ilTemplate
     * @throws ilCtrlException
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     * @throws Exception
     * @throws ilWACException
     */
	protected function buildContentTemplate(bool $light_version = false): ilTemplate
	{
		/**
		 * @var $tpl    ilTemplate
		 */
		global $tpl, $DIC;
		$plugin = ilInteractiveVideoPlugin::getInstance();
        $DIC->ui()->mainTemplate()->addJavaScript(self::PATH . '/js/InteractiveVideoQuestionCreator.js');
        if($this->object->isMarkerActive()){
            $DIC->ui()->mainTemplate()->addJavaScript(self::PATH . '/js/InteractiveVideoOverlayMarker.js');
            $DIC->ui()->mainTemplate()->addOnLoadCode('il.InteractiveVideoOverlayMarker.checkForEditScreen();');
        }
		$player_id = ilInteractiveVideoUniqueIds::getInstance()->getNewId();
		$video_tpl = new ilTemplate("tpl.video_tpl.html", true, true, $plugin->getDirectory());

		$object = new ilInteractiveVideoSourceFactoryGUI($this->object);
		$object->addPlayerElements($tpl);

		if($this->object->getTaskActive())
		{
			$video_tpl->setCurrentBlock('task_description');
			$video_tpl->setVariable('TASK_TEXT',$plugin->txt('task'));
			$video_tpl->setVariable('TASK_DESCRIPTION', $this->object->getTask());
			$video_tpl->setVariable('PLAYER_ID', $player_id);
			$video_tpl->parseCurrentBlock();
		}

		$this->addBackButtonIfParameterExists($video_tpl);

		$video_tpl->setVariable('VIDEO_PLAYER', $object->getPlayer($player_id)->get());
		if( ! $light_version) {
            $video_tpl->setVariable('IV_BOOTSTRAP_CLASS_IF_NOT_LIGHT_VERSION', 'col-sm-6 col-md-6 col-lg-6');
        }
		$form = new ilPropertyFormGUI();
		$ckeditor = new ilTextAreaInputCkeditorGUI('comment_text', 'comment_text');
		$form->addItem($ckeditor);
		$video_tpl->setVariable('COMMENT_TEXT', $form->getHTML());
		$video_tpl->setVariable('PLAYER_ID', $player_id);
		$this->objComment = new ilObjComment();
		$this->objComment->setObjId($this->object->getId());
		$this->objComment->setIsPublic($this->object->isPublic());
		$this->objComment->setIsAnonymized($this->object->isAnonymized());
		$this->objComment->setIsRepeat($this->object->isRepeat());
		$modal = ilInteractiveVideoModalExtension::getInstance();
		$modal->setId("ilQuestionModal");
		$modal->setType(ilModalGUI::TYPE_LARGE);
		$modal->setBody('');
		$video_tpl->setVariable("MODAL_QUESTION_OVERLAY", $modal->getHTML());
        $this->addJavascriptAndCSSToTemplate($DIC->ui()->mainTemplate());
        if($this->object->getEnableCommentStream() !== 0){
            $video_tpl->setVariable('TXT_COMMENTS', $plugin->txt('comments'));
        }
        if($this->object->doesTocCommentExists()){
            $video_tpl->setVariable('TXT_TOC', $plugin->txt('toc'));
        }

		if($light_version) {
            $video_tpl->setVariable('LIGHT_VERSION', 'iv_light_version');
        }
		if($this->object->getEnableToolbar() == "1"){
			$video_tpl->setVariable('SHOW_ALL_COMMENTS', $plugin->txt('show_all_comments'));
			$video_tpl->setVariable('AUTHOR_FILTER', $plugin->txt('author_filter'));
			$video_tpl->setVariable('LAYOUT_FILTER', $plugin->txt('layout_filter'));
		}

		$video_tpl->setVariable('CONFIG', $this->initPlayerConfig($player_id, $this->object->getSourceId()));

		if($this->object->getEnableComment() == 1 && ! $light_version)
		{
            if(!$this->checkPermissionBool('write'))
            {
                $comments_tpl = new ilTemplate("tpl.comments_form.html", true, true, $this->plugin->getDirectory());
                $comments_tpl->setVariable('PLAYER_ID', $player_id);
                $comments_tpl->setVariable('COMMENT_TIME_END', $this->plugin->txt('time_end'));
                $picker = new ilInteractiveVideoTimePicker('comment_time_end', 'comment_time_end_' . $player_id);
                $comments_tpl->setVariable('COMMENT_TIME_END_PICKER', $picker->render());
                if($this->object->isMarkerActive()) {
                    $comments_tpl->setVariable('TXT_COMMENT', $this->plugin->txt('insert_comment'));
                } else {
                    $comments_tpl->setVariable('TXT_COMMENT', $this->plugin->txt('insert_comment_only'));
                }
                $comments_tpl->setVariable('TXT_ENDTIME_WARNING', $this->plugin->txt('endtime_warning'));
                $comments_tpl->setVariable('TXT_NO_TEXT_WARNING', $this->plugin->txt('no_text_warning'));
                $comments_tpl->setVariable('TXT_IS_PRIVATE', $this->plugin->txt('is_private_comment'));
                $marker_template = '';
                if( ($this->object->isMarkerActive() &&
                        $this->object->getMarkerForStudents() == 1) || $DIC->access()->checkAccess('write', '', $this->object->getRefId()))
                {
                    $marker_template = $this->buildMarkerEditorTemplate()->get();
                }
                $comments_tpl->setVariable('MARKER_EDITOR', $marker_template);
                $comments_tpl->setVariable('TXT_POST', $this->lng->txt('save'));
                $comments_tpl->setVariable('TXT_CANCEL', $this->plugin->txt('cancel'));
                $video_tpl->setVariable("COMMENTS_FORM", $comments_tpl->get());
            }
            else if($this->checkPermissionBool('write'))
            {
                $comments_tpl = new ilTemplate("tpl.comments_form.html", true, true, $this->plugin->getDirectory());
                $comments_tpl->setVariable('PLAYER_ID', $player_id);
                $comments_tpl->setVariable('COMMENT_TIME_END', $this->plugin->txt('time_end'));
                $picker = new ilInteractiveVideoTimePicker('comment_time_end', 'comment_time_end_' . $player_id);
                $comments_tpl->setVariable('COMMENT_TIME_END_PICKER', $picker->render());

                if($this->object->isMarkerActive()) {
                    $comments_tpl->setVariable('TXT_COMMENT', $this->plugin->txt('insert_comment'));
                } else {
                    $comments_tpl->setVariable('TXT_COMMENT', $this->plugin->txt('insert_comment_only'));
                }
                $comments_tpl->setVariable('TXT_ENDTIME_WARNING', $this->plugin->txt('endtime_warning'));
                $comments_tpl->setVariable('TXT_NO_TEXT_WARNING', $this->plugin->txt('no_text_warning'));
                $comments_tpl->setVariable('TXT_IS_PRIVATE', $this->plugin->txt('is_private_comment'));
                $marker_template = '';
                if( $this->object->isMarkerActive() ){
                    $marker_template = $this->buildMarkerEditorTemplate()->get();
                }

                $comments_tpl->setVariable('MARKER_EDITOR', $marker_template);
                $comments_tpl->setVariable('TXT_POST', $this->lng->txt('save'));
                $comments_tpl->setVariable('TXT_CANCEL', $this->plugin->txt('cancel'));
                $video_tpl->setVariable("COMMENTS_FORM", $comments_tpl->get());
            }
		}

        $this->appendQuestionModalToTemplate($video_tpl, $player_id);
		return $video_tpl;
	}

    /**
     * @throws ilTemplateException
     */
    protected function appendQuestionModalToTemplate(ilTemplate $video_tpl, string $player_id): void
    {
        $modal = ilInteractiveVideoModalExtension::getInstance();
        $modal->setId('ilQuestionModal_' . $player_id);
        $modal->setType(ilInteractiveVideoModalExtension::TYPE_XL);
        $video_tpl->setVariable("MODAL_QUESTION_OVERLAY", $modal->getHTML());
        $modal = ilInteractiveVideoModalExtension::getInstance();
        $modal->setId("ilInteractiveVideoAjaxModal");
        $modal->setType(ilInteractiveVideoModalExtension::TYPE_XL);
        $video_tpl->setVariable("MODAL_INTERACTION_OVERLAY", $modal->getHTML());
    }

    /**
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
    protected function buildMarkerEditorTemplate(): ilTemplate
    {
        $marker_tpl = new ilTemplate("tpl.marker_editor.html", true, true, $this->plugin->getDirectory());

        $marker_tpl->setVariable('TXT_COLOR', $this->plugin->txt('color'));
        $marker_tpl->setVariable('TXT_STROKE', $this->plugin->txt('stroke'));
        $marker_tpl->setVariable('TXT_WIDTH', $this->plugin->txt('width'));
        $marker_tpl->setVariable('TXT_HEIGHT', $this->plugin->txt('height'));
        $marker_tpl->setVariable('TXT_ROTATE', $this->plugin->txt('rotate'));
        $marker_tpl->setVariable('TXT_RECTANGLE', $this->plugin->txt('rectangle'));
        $marker_tpl->setVariable('TXT_ARROW', $this->plugin->txt('arrow'));
        $marker_tpl->setVariable('TXT_CIRCLE', $this->plugin->txt('circle'));
        $marker_tpl->setVariable('TXT_SCALE', $this->plugin->txt('scale'));
        $marker_tpl->setVariable('TXT_LINE', $this->plugin->txt('line'));
        $marker_tpl->setVariable('TXT_ADD_MARKER', $this->plugin->txt('insert_marker'));
        $marker_tpl->setVariable('TXT_ADD_MARKER_INFO', $this->plugin->txt('insert_marker_info'));
        $marker_tpl->setVariable('TXT_DELETE', $this->plugin->txt('delete_marker'));
        $marker_tpl->setVariable('TXT_TEXT', $this->plugin->txt('text'));
        $marker_tpl->setVariable('TXT_FONT_SIZE', $this->plugin->txt('font_size'));
        return $marker_tpl;
    }

    /**
     * @param $video_tpl ilTemplate
     * @throws ilTemplateException
     */
	protected function addBackButtonIfParameterExists($video_tpl): void
	{
		/**
		 * @var $ilObjDataCache ilObjectDataCache
		 * @var $lng ilLanguage
		 */
		global $lng, $ilObjDataCache;

        $ref_id = 0;
        $get = $this->http->wrapper()->query();
        if($get->has('xvid_referrer_ref_id')){
            $xvid_referrer_ref_id = $get->retrieve('xvid_referrer_ref_id', $this->refinery->kindlyTo()->int());
        }

        $xvid_referrer = '';
        if($get->has('xvid_referrer')){
            $xvid_referrer = $get->retrieve('xvid_referrer', $this->refinery->kindlyTo()->string());
            $xvid_referrer = ilInteractiveVideoPlugin::stripSlashesWrapping($xvid_referrer);
        }
        if (isset($xvid_referrer_ref_id)) {
            $ref_id = (int) $xvid_referrer_ref_id;
        }
		$link = urldecode($xvid_referrer);
		$url = parse_url(ILIAS_HTTP_PATH);
		$link = $url['scheme'] . '://' . $url['host'] . (isset($url['port']) ?  ':' . $url['port'] : '') . $link;
		if($ref_id > 0)
		{
			$obj_id		= $ilObjDataCache->lookupObjId($ref_id);
			$title		= $ilObjDataCache->lookupTitle($obj_id);
			$type		=  $ilObjDataCache->lookupType($obj_id);
			$txt		= ilInteractiveVideoPlugin::getInstance()->txt('back_to') . ' ' . $title;
			$back_to_text = sprintf(ilInteractiveVideoPlugin::getInstance()->txt('back_to_title'), $title, $lng->txt($type));

			$link_button = ilLinkButton::getInstance();
			$link_button->setCaption($txt, false);
			$link_button->setUrl($link);

			$video_tpl->setCurrentBlock('return_link');
			$video_tpl->setVariable('RETURN_LINK', $link_button->render());
			$video_tpl->setVariable('BACK_TO_TITLE', $back_to_text);
			$video_tpl->setVariable('BACK_TO_TEXT', $txt);
			$video_tpl->setVariable('RETURN_HREF', $link);
			$video_tpl->setVariable('BACK_CANCEL', $lng->txt('cancel'));
			$video_tpl->parseCurrentBlock();
		}
	}

    /**
     * @return string
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
	public function getInteractiveForm(): string
	{
		/**
		 * $tpl ilTemplate
		 */
		global $tpl, $DIC;
		$plugin = ilInteractiveVideoPlugin::getInstance();

        $DIC->ui()->mainTemplate()->addJavaScript(self::PATH .'/js/InteractiveVideoQuestionCreator.js');
        $DIC->ui()->mainTemplate()->addCss(self::PATH .'/templates/default/xvid.css');
		$simple_choice = new SimpleChoiceQuestion();
        $ajax_object   = new SimpleChoiceQuestionAjaxHandler();
        $get = $this->http->wrapper()->query();
        $question_id = 0;
        if($get->has('comment_id')){
            $comment_id = $get->retrieve('comment_id', $this->refinery->kindlyTo()->int());
            $question_id = $simple_choice->existQuestionForCommentId($comment_id);
            $question = new ilTemplate("tpl.simple_questions.html", true, true, $plugin->getDirectory());
        }

		$ck_editor = new ilTemplate("tpl.ckeditor_mathjax.html", true, true, $plugin->getDirectory());
		$mathJaxSetting = new ilSetting('MathJax');
		if($mathJaxSetting->get('enable'))
		{
			$tpl->addJavaScript($mathJaxSetting->get('path_to_mathjax'));
			$ck_editor->setVariable('MATH_JAX_CONFIG', $mathJaxSetting->get('path_to_mathjax'));
		}
		$question->setVariable('CK_CONFIG', $ck_editor->get());
		$question->setVariable('ANSWER_TEXT',		$plugin->txt('answer_text'));
		$question->setVariable('CORRECT_SOLUTION', 	$plugin->txt('correct_solution'));
		if($question_id > 0)
		{
			$question->setVariable('JSON', $ajax_object->getAnswersForQuestionId($question_id));
			$question->setVariable('QUESTION_TYPE', $simple_choice->getTypeByQuestionId($question_id));
			$question->setVariable('QUESTION_TEXT', $simple_choice->getQuestionTextQuestionId($question_id));
		}
		else
		{
            $answers = [];
			$answers_array = [];
			$answers_correct = [];
            $post = $this->http->wrapper()->post();
            if($post->has('answer'))
            {
                $answers_array = $post->retrieve('answer', $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->string()));
            }
            if($post->has('correct'))
            {
                $answers_correct = $post->retrieve('correct', $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->int()));
            }
			if(sizeof($answers_array) > 0)
			{
				foreach($answers_array as $key => $value)
				{
					$correct = 0;
					if(array_key_exists($key, $answers_correct))
					{
						$correct = 1;
					}
					array_push($answers, ['answer' => $value, 'correct' => $correct]);
				}
			}
			$question->setVariable('JSON', json_encode($answers));
			$question->setVariable('QUESTION_TYPE', 0);
			$question->setVariable('QUESTION_TEXT');
		}
		$lng = ilInteractiveVideoPlugin::getInstance();
		$question->setVariable('LABEL_FEEDBACK_NEUTRAL',		json_encode($lng->txt('feedback_neutral')));
		$question->setVariable('LABEL_JUMP_NEUTRAL',			json_encode($lng->txt('feedback_jump_neutral')));
		$question->setVariable('LABEL_JUMP_NEUTRAL_INFO',		json_encode($lng->txt('feedback_jump_neutral_info')));
		$question->setVariable('LABEL_REPOSITORY_NEUTRAL',		json_encode($lng->txt('feedback_repository_neutral')));
		$question->setVariable('LABEL_REPOSITORY_NEUTRAL_INFO',	json_encode($lng->txt('feedback_repository_neutral_info')));
		$question->setVariable('LABEL_FEEDBACK_CORRECT',		json_encode($lng->txt('feedback_correct')));
		$question->setVariable('LABEL_JUMP_CORRECT',			json_encode($lng->txt('is_jump_correct')));
		$question->setVariable('LABEL_JUMP_CORRECT_INFO',		json_encode($lng->txt('is_jump_correct_info')));
		$question->setVariable('LABEL_REPOSITORY_CORRECT',		json_encode($lng->txt('feedback_correct_obj')));
		$question->setVariable('LABEL_REPOSITORY_CORRECT_INFO',	json_encode($lng->txt('feedback_correct_obj_info')));
		$question->setVariable('LABEL_TIME',	json_encode($lng->txt('time_for_preview')));
		$question->setVariable('QUESTION_ID', $question_id);
		return $question->get();
	}

    /**
     * @var array
     */
    protected $custom_css = [
        '/templates/default/xvid.css',
        '/libs/npm/node_modules/plyr/dist/plyr.css',
        '/libs/npm/node_modules/bootstrap/dist/css/bootstrap.css',
        '/libs/Bootstraptoggle/bootstrap2-toggle.min.css',
        '/libs/npm/node_modules/bootstrap-timepicker/css/bootstrap-timepicker.min.css'
    ];

    /**
     * @var array
     */
    protected $custom_javascript = [
                '/libs/npm/node_modules/bootstrap/dist/js/bootstrap.js',
         		'/libs/Bootstraptoggle/bootstrap2-toggle.min.js',
		        '/libs/npm/node_modules/plyr/dist/plyr.min.js',
		        '/libs/npm/node_modules/svg.js/dist/svg.min.js',
		        '/libs/npm/node_modules/svg.draggable.js/dist/svg.draggable.min.js',
		        '/libs/npm/node_modules/bootstrap-timepicker/js/bootstrap-timepicker.min.js',
		        '/js/InteractiveVideoQuestionViewer.js',
		        '/js/InteractiveVideoPlayerComments.js',
		        '/js/InteractiveVideoPlayerFunctions.js',
		        '/js/InteractiveVideoPlayerAbstract.js',
		        '/js/InteractiveVideoPlayerResume.js',
		        '/js/InteractiveVideoSubtitle.js',
		        '/js/InteractiveVideoOverlayMarker.js',
		        '/js/InteractiveVideoModalHelper.js'
    ];

    protected function addJavascriptAndCSSToTemplate($tpl): void
    {
        foreach($this->custom_css as $file)
        {
            $tpl->addCss(self::PATH . $file);
        }

        foreach($this->custom_javascript as $file)
        {
            $tpl->addJavaScript(self::PATH . $file, true, 2);
        }
    }

    /**
     * @param      $player_id
     * @param      $video_type
     * @param bool $edit_screen
     * @return string
     * @throws ilCtrlException
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     * @throws ilWACException
     */
	protected function initPlayerConfig($player_id, $video_type, bool $edit_screen = false): string
	{
		/**
		 * $ilUser ilObjUser
		 * $tpl ilTemplate
		 */
		global $ilUser, $tpl, $DIC;

		$plugin = ilInteractiveVideoPlugin::getInstance();
		$this->addJavascriptAndCSSToTemplate($DIC->ui()->mainTemplate());
		ilTextAreaInputCkeditorGUI::appendJavascriptFile();

		$config_tpl = new ilTemplate("tpl.video_config.html", true, true, $plugin->getDirectory());
		$config_tpl->setVariable('PLAYER_ID', $player_id);
        $get = $this->http->wrapper()->query();
        if($get->has('ref_id')){
            $org_ref_id = $get->retrieve('ref_id', $this->refinery->kindlyTo()->int());
        }
		$this->ctrl->setParameterByClass('ilObjInteractiveVideoGUI', 'ref_id', $this->ref_id);
		$config_tpl->setVariable('PLAYER_TYPE', $video_type);
		$config_tpl->setVariable('VIDEO_FINISHED_POST_URL', $this->ctrl->getLinkTargetByClass(['ilRepositoryGUI', 'ilObjInteractiveVideoGUI'], 'postVideoFinishedPerAjax', '', true));
		$config_tpl->setVariable('VIDEO_STARTED_POST_URL', $this->ctrl->getLinkTargetByClass(['ilRepositoryGUI', 'ilObjInteractiveVideoGUI'], 'postVideoStartedPerAjax', '', true));
		$config_tpl->setVariable('QUESTION_GET_URL', $this->ctrl->getLinkTargetByClass(['ilRepositoryGUI', 'ilObjInteractiveVideoGUI'], 'getQuestionPerAjax', '', true));
		$config_tpl->setVariable('QUESTION_POST_URL', $this->ctrl->getLinkTargetByClass(['ilRepositoryGUI', 'ilObjInteractiveVideoGUI'], 'postAnswerPerAjax', '', true));
		$config_tpl->setVariable('POST_COMMENT_URL', $this->ctrl->getLinkTargetByClass(['ilRepositoryGUI', 'ilObjInteractiveVideoGUI'], 'postComment', '', true));
        $config_tpl->setVariable('GET_COMMENT_MARKER_MODAL', $this->ctrl->getLinkTargetByClass(['ilRepositoryGUI', 'ilObjInteractiveVideoGUI'], 'getCommentAndMarkerForm', '', true));
        $config_tpl->setVariable('GET_CHAPTER_MODAL', $this->ctrl->getLinkTargetByClass(['ilRepositoryGUI', 'ilObjInteractiveVideoGUI'], 'getChapterForm', '', true));
        $config_tpl->setVariable('GET_QUESTION_CREATION_MODAL', $this->ctrl->getLinkTargetByClass(['ilRepositoryGUI', 'ilObjInteractiveVideoGUI'], 'showTutorInsertQuestionFormAjax', '', true));
        $this->ctrl->setParameterByClass('ilObjInteractiveVideoGUI', 'ref_id', $org_ref_id);
		$config_tpl->setVariable('SEND_BUTTON', $plugin->txt('send'));
		$config_tpl->setVariable('CLOSE_BUTTON', $plugin->txt('close'));
		$config_tpl->setVariable('FEEDBACK_JUMP_TEXT', $plugin->txt('feedback_jump_text'));
		$config_tpl->setVariable('LEARNING_RECOMMENDATION_TEXT', $plugin->txt('learning_recommendation'));
		$config_tpl->setVariable('MORE_INFORMATION_TEXT', $plugin->txt('more_informations'));
		$config_tpl->setVariable('SOLUTION_TEXT', $plugin->txt('solution'));
		$config_tpl->setVariable('REPEAT_TEXT', $plugin->txt('repeat'));
		$config_tpl->setVariable('ALREADY_ANSWERED_TEXT', $plugin->txt('already_answered'));
		$config_tpl->setVariable('COMPULSORY', $plugin->txt('compulsory_question'));
		$config_tpl->setVariable('QUESTION_TEXT', $plugin->txt('question'));
		$config_tpl->setVariable('PRIVATE_TEXT', $plugin->txt('is_private_comment'));
		$config_tpl->setVariable('RESET_TEXT', $plugin->txt('reset'));
		$config_tpl->setVariable('AUTHOR_FILTER', $plugin->txt('author_filter'));
		$config_tpl->setVariable('LAYOUT_FILTER', $plugin->txt('layout_filter'));
		$config_tpl->setVariable('SWITCH_ON', $plugin->txt('switch_on'));
		$config_tpl->setVariable('SWITCH_OFF', $plugin->txt('switch_off'));
		$config_tpl->setVariable('SAVE', $plugin->txt('save'));
		$config_tpl->setVariable('ADD_COMMENT', $plugin->txt('insert_comment'));
        if($this->object->isMarkerActive()) {
            $config_tpl->setVariable('ADD_COMMENT', $plugin->txt('insert_comment'));
        } else {
            $config_tpl->setVariable('ADD_COMMENT', $plugin->txt('insert_comment_only'));
        }
		$config_tpl->setVariable('SHOW_BEST_SOLUTION', $plugin->txt('show_best_solution'));
		$config_tpl->setVariable('AT_LEAST_ONE_ANSWER', $plugin->txt('at_least_one_answer'));
        $config_tpl->setVariable('REPLY_TO_TEXT',  $plugin->txt('reply_to'));
        $config_tpl->setVariable('JUMP_TO_TIME',  $plugin->txt('jump_to_timestamp'));
        $config_tpl->setVariable('SIMILAR_SIZE',  $plugin->txt('similarSize'));
        $config_tpl->setVariable('BIG_VIDEO',  $plugin->txt('bigVideo'));
        $config_tpl->setVariable('VERY_LARGE',  $plugin->txt('veryBigVideo'));
		$config_tpl->setVariable('IS_CHRONOLOGIC_VALUE', $this->object->isChronologic());
		$config_tpl->setVariable('AUTO_RESUME_AFTER_QUESTION', $this->object->isAutoResumeAfterQuestion());
		$config_tpl->setVariable('ANON_COMMENTS', $this->object->isAnonymized());
		$config_tpl->setVariable('FIXED_MODAL', $this->object->isFixedModal());
		$config_tpl->setVariable('SHOW_TOC_FIRST', $this->object->getShowTocFirst());
		$config_tpl->setVariable('ENABLE_COMMENT_STREAM', $this->object->getEnableCommentStream());
		$config_tpl->setVariable('LAYOUT_WIDTH', $this->object->getLayoutWidthTransformed());
		$config_tpl->setVariable('HAS_TRACKS', $this->getSubtitleDataAndFilesForJson());
		$config_tpl->setVariable('SHOW_TOOLBAR', $this->object->getEnableToolbar());
		$config_tpl->setVariable('SHOW_ONLY_UNTIL_PLAYHEAD', $this->object->isChronologic());
		$ck_editor = new ilTemplate("tpl.ckeditor_mathjax.html", true, true, $plugin->getDirectory());
		$mathJaxSetting = new ilSetting('MathJax');
		if($mathJaxSetting->get('enable'))
		{

			$tpl->addJavaScript($mathJaxSetting->get('path_to_mathjax'));
			$ck_editor->setVariable('MATH_JAX_CONFIG', $mathJaxSetting->get('path_to_mathjax'));
		}
		$ck_editor->touchBlock('small_editor');
		$config_tpl->setVariable('CK_CONFIG', $ck_editor->get());

		$simple_choice = new SimpleChoiceQuestion();
		$ignore = $simple_choice->getAllNonRepeatAnsweredQuestion($ilUser->getId());
//		$repeatCorrect = 1;  //switch this: 1 --> repeat questons disregarding status, 0 --> only repeat incorrectly answered
		if($this->object->isRepeat())
		{
			$correct_question_id = $simple_choice->getAllRepeatCorrectlyAnsweredQuestion($ilUser->getId()); //marko - only show remaining incorrectly answered questions
			$ignore = array_merge($ignore,$correct_question_id);  //marko - see above
		}
		$config_tpl->setVariable('IGNORE_QUESTIONS', json_encode($ignore));

		if($this->object->isAnonymized())
		{
			$config_tpl->setVariable('USERNAME');
		}
		else
		{
			$config_tpl->setVariable('USERNAME', ilObjComment::lookupUsername($ilUser->getId()));
			$config_tpl->setVariable('USER_IMAGE', ilObjComment::getUserImageInBase64($ilUser->getId()));
		}

		$stop_points = [];
		$comments    = [];
        $comments_toc= [];
		$image_cache = [];
        $compulsory_questions = [];
		if( ! $edit_screen)
		{
			$stop_points = $this->objComment->getStopPoints();
			$comments    = $this->objComment->getContentComments();
			$comments_toc= $this->objComment->getContentComments(true);
			$image_cache = ilObjComment::getUserImageCache();
            $compulsory_questions = SimpleChoiceQuestion::getAllCompulsoryQuestions($this->obj_id);
		}

		$config_tpl->setVariable('STOP_POINTS', json_encode($stop_points));
		$config_tpl->setVariable('COMPULSORY_QUESTIONS', json_encode($compulsory_questions));
		$config_tpl->setVariable('COMMENTS', json_encode($comments));
		$config_tpl->setVariable('COMMENTS_TOC', json_encode($comments_toc));
		$config_tpl->setVariable('USER_IMAGES_CACHE', json_encode($image_cache));
		$config_tpl->setVariable('INTERACTIVE_VIDEO_REF_ID', $this->object->getRefId());
		$config_tpl->setVariable('INTERACTIVE_INSTALLATION_CLIENT_ID', CLIENT_ID);

		return $config_tpl->get();
	}

    /**
     * @throws ilCtrlException
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
    public function showTutorInsertQuestionFormAjax(): void
    {
        $simple_question = new SimpleChoiceQuestionFormEditGUI($this->plugin, $this->object);
        $form = $simple_question->initQuestionForm(true);
        $ck = new ilTextAreaInputCkeditor($this->plugin);
        $ck->appendCkEditorMathJaxSupportToForm($form);
        $form->addCommandButton('insertQuestion', $this->lng->txt('insert'));
        $form->addCommandButton('editComments', $this->lng->txt('cancel'));
        echo $form->getHTML();
        $this->callExit();
    }

    /**
     * @throws ilCtrlException
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
    public function getCommentAndMarkerForm(): void
    {
        $form = $this->initCommentForm();

        $form->addCommandButton('insertTutorCommentAjax', $this->lng->txt('insert'));
        $form->addCommandButton('cancelCommentsAjax', $this->lng->txt('cancel'));
        $my_tpl = $this->getCommentTemplate();
        $my_tpl->setVariable('FORM',$form->getHTML());
        echo $my_tpl->get();
        $this->callExit();
    }

    public function getChapterForm(): void
    {
        $form = $this->initChapterForm();

        $form->addCommandButton('insertTutorChapter', $this->lng->txt('insert'));
        $form->addCommandButton('cancelCommentsAjax', $this->lng->txt('cancel'));
        echo $form->getHTML();
        $this->callExit();
    }

    /**
     *
     */
    public function insertTutorCommentAjax(): void
    {
        $this->insertComment(1, false, true);
    }

    /**
     * @throws ilCtrlException
     */
    public function cancelCommentsAjax(): void
    {
        $this->redirectToShowContentOrEditComments(true);
    }

    /**
     * @param $ajax
     * @throws ilCtrlException
     */
    private function redirectToShowContentOrEditComments($ajax): void
    {
        if ($ajax) {
            $this->ctrl->redirect($this, 'showContent');
        } else {
            $this->ctrl->redirect($this, 'editComments');
        }
    }

    /**
     * @throws ilWACException
     * @throws ilTemplateException
     * @throws ilCtrlException
     * @throws ilSystemStyleException
     */
    protected function getCommentTemplate(): ilTemplate
    {
        /**
         * @var $tpl ilTemplate
         * @var $ilAccess ilAccessHandler
         */
        global $tpl, $ilAccess, $DIC;

        $my_tpl = new ilTemplate("tpl.comment_form.html", true, true, $this->plugin->getDirectory());
        $object = new ilInteractiveVideoSourceFactoryGUI($this->object);
        $object->addPlayerElements($tpl);

        if($this->object->isMarkerActive()) {
            $marker_template = '';
            if($this->object->getMarkerForStudents() == 1 || $ilAccess->checkAccess('write', '', $this->object->getRefId()))
            {
                $marker_template = $this->buildMarkerEditorTemplate()->get();
            }

            $player_id = ilInteractiveVideoUniqueIds::getInstance()->getNewId();
            $my_tpl->setVariable('PLAYER', $object->getPlayer($player_id)->get() . $this->initPlayerConfig($player_id, $this->object->getSourceId(), true));
            $my_tpl->setVariable('MARKER', $marker_template);
            $my_tpl->setVariable('PLAYER_ID', $player_id);
            $DIC->ui()->mainTemplate()->addOnLoadCode('il.InteractiveVideoPlayerFunction.refreshTimerInEditScreen("'.$player_id.'");');
        }

        return $my_tpl;
    }

    /**
     * @param ilPropertyFormGUI $form
     * @return bool
     */
    protected function validateCustom(ilPropertyFormGUI $form): bool
	{
        $source_id = $form->getInput('source_id');
        $this->object->setSourceId(ilInteractiveVideoPlugin::stripSlashesWrapping($source_id));
        $gui_factory = new ilInteractiveVideoSourceFactoryGUI($this->object);
        $check = $gui_factory->checkForm($form);
        if($check === false) {
            $this->tpl->setOnScreenMessage("failure", $this->plugin->txt('enter_videos_source'), true);
            return false;
        }
		return parent::validateCustom($form);
	}

	/**
	 * @param ilPropertyFormGUI $form
	 */
    protected function updateCustom(ilPropertyFormGUI $form): void
	{

		$is_task = $form->getInput('is_task');
		$this->object->setTaskActive((int)$is_task);

		$task = $form->getInput('task');
		$this->object->setTask(ilInteractiveVideoPlugin::stripSlashesWrapping($task));

		$is_anonymized = $form->getInput('is_anonymized');
		$this->object->setIsAnonymized((int)$is_anonymized);

		$is_repeat = $form->getInput('is_repeat');
		$this->object->setIsRepeat((int)$is_repeat);

		$is_public = $form->getInput('is_public');
		$this->object->setIsPublic((int)$is_public);

		$is_online = $form->getInput('is_online');
		$this->object->setOnline((int)$is_online);

		$is_chronologic = $form->getInput('is_chronologic');
		$this->object->setIsChronologic((int)$is_chronologic);

		$enable_comment = $form->getInput('enable_comment');
		$this->object->setEnableComment((int)$enable_comment);

		$show_toolbar = $form->getInput('show_toolbar');
		$this->object->setEnableToolbar((int)$show_toolbar);

        $show_toc_first = $form->getInput('show_toc_first');
		$this->object->setShowTocFirst((int)$show_toc_first);

        $enable_comment_stream = $form->getInput('enable_comment_stream');
		$this->object->setEnableCommentStream((int)$enable_comment_stream);

		$auto_resume = $form->getInput('auto_resume');
		$this->object->setAutoResumeAfterQuestion((int)$auto_resume);

		$fixed_modal = $form->getInput('fixed_modal');
		$this->object->setFixedModal((int)$fixed_modal);

        $marker_for_students = $form->getInput('marker_for_students');
        $this->object->setMarkerForStudents((int)$marker_for_students);

        $layout_width = $form->getInput('layout_width');
        $this->object->setLayoutWidth((int)$layout_width);

        $source_id = $form->getInput('source_id');
        $this->object->setSourceId(ilInteractiveVideoPlugin::stripSlashesWrapping($source_id));

        $factory = new ilInteractiveVideoSourceFactoryGUI($this->object);
        $check = $factory->checkForm($form);

        if($check && $source_id !== "") {
            $this->object->setSourceId(ilInteractiveVideoPlugin::stripSlashesWrapping($source_id));
            $factory = new ilInteractiveVideoSourceFactory();
            $source = $factory->getVideoSourceObject($source_id);
            if($source !== null) {
                $source->doUpdateVideoSource($this->obj_id);
            }
            $this->object->update();
            parent::updateCustom($form);
        }


	}

    /**
     * @param string $new_type
     * @return array
     */
    protected function initCreationForms(string $new_type): array
	{
        $form_array =
            [
                    self::CFORM_NEW => $this->initCreateForm($new_type),
                    self::CFORM_IMPORT => $this->initImportForm($new_type)
            ];
		return $form_array;
	}

    /**
     * @param string $new_type
     * @return ilPropertyFormGUI
     */
    protected function initCreateForm(string $new_type) : ilPropertyFormGUI|Standard|array
    {
        /* @var $form Standard */
		$form = parent::initCreateForm($new_type);
		return $form;
	}

    /**
     * @param ilPropertyFormGUI $a_form
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
    protected function initEditCustomForm(ilPropertyFormGUI $a_form) : void
    {
		/**
		 * @var $ilTabs ilTabsGUI
		 */
		global $ilTabs, $DIC;
		$ilTabs->activateTab('editProperties');
		$ilTabs->activateSubTab('editProperties');

        //$DIC->ui()->mainTemplate()->addJavaScript('Customizing/global/plugins/Services/Repository/RepositoryObject/InteractiveVideo/js/form/InteractiveVideoEditorInit.js');
        if($a_form === null) {
            $a_form = new ilPropertyFormGUI();
        }
        $a_form = $this->selectSource($a_form);
		$this->appendCkEditorMathJaxSupportToForm($a_form);
        $DIC->ui()->mainTemplate()->addOnLoadCode('il.InteractiveVideoEditor.createInstance("task")');
		$online = new ilCheckboxInputGUI($this->lng->txt('online'), 'is_online');
		$a_form->addItem($online);
		$this->appendDefaultFormOptions($a_form);
	}

    /**
     * @param ilPropertyFormGUI $a_form
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
	protected function appendCkEditorMathJaxSupportToForm(ilPropertyFormGUI $a_form): void
	{
		/**
		 * @var $tpl ilTemplate
		 */
		global $tpl;
		$ck_editor = new ilTemplate("tpl.ckeditor_mathjax.html", false, false, $this->plugin->getDirectory());
		$mathJaxSetting = new ilSetting('MathJax');
		if($mathJaxSetting->get('enable'))
		{
			$tpl->addJavaScript($mathJaxSetting->get('path_to_mathjax'));
			$ck_editor->setVariable('MATH_JAX_CONFIG', $mathJaxSetting->get('path_to_mathjax'));
		}
		$custom = new ilCustomInputGUI();
		$custom->setHtml($ck_editor->get());
		$a_form->addItem($custom);
	}


	/**
	 * @param ilPropertyFormGUI $a_form
	 */
	protected function appendDefaultFormOptions(ilPropertyFormGUI $a_form, string $form_rendered = null): void
	{
		$plugin = ilInteractiveVideoPlugin::getInstance();

		$section = new ilFormSectionHeaderGUI();
		$section->setTitle($plugin->txt('task'));
		$a_form->addItem($section);

		$description_switch = new ilCheckboxInputGUI($plugin->txt('task_switch'),'is_task');
		$description_switch->setInfo($plugin->txt('task_switch_info'));
		$description = xvidUtils::constructTextAreaFormElement('task', 'task');
		$description_switch->addSubItem($description);
		$a_form->addItem($description_switch);

        $section = new ilFormSectionHeaderGUI();
        $section->setTitle($plugin->txt('display'));
        $a_form->addItem($section);

        $show_toolbar = new ilCheckboxInputGUI($plugin->txt('show_toolbar'), 'show_toolbar');
        $show_toolbar->setInfo($plugin->txt('show_toolbar_info'));
        $a_form->addItem($show_toolbar);

        $show_toc_first = new ilCheckboxInputGUI($plugin->txt('show_toc_first'), 'show_toc_first');
        $show_toc_first->setInfo($plugin->txt('show_toc_first_info'));
        $a_form->addItem($show_toc_first);

        $enable_comment_stream = new ilCheckboxInputGUI($plugin->txt('enable_comment_stream'), 'enable_comment_stream');
        $enable_comment_stream->setInfo($plugin->txt('enable_comment_stream_info'));
        $a_form->addItem($enable_comment_stream);

        $display_width_group = new ilRadioGroupInputGUI($plugin->txt('display_width'), 'layout_width');
        $opt = new ilRadioOption(
            $plugin->txt('similarSize'),
            ilObjInteractiveVideo::LAYOUT_SIMILAR,
            $plugin->txt('similarSize_info')
        );
        $display_width_group->addOption($opt);
        $opt = new ilRadioOption(
            $plugin->txt('bigVideo'),
            ilObjInteractiveVideo::LAYOUT_BIG_VIDEO,
            $plugin->txt('bigVideo_info')
        );
        $display_width_group->addOption($opt);
        $opt = new ilRadioOption(
            $plugin->txt('veryBigVideo'),
            ilObjInteractiveVideo::LAYOUT_VERY_BIG_VIDEO,
            $plugin->txt('veryBigVideo_info')
        );
        $display_width_group->addOption($opt);

        $a_form->addItem($display_width_group);

		$section = new ilFormSectionHeaderGUI();
		$section->setTitle($plugin->txt('comments'));
		$a_form->addItem($section);

		$anonymize = new ilCheckboxInputGUI($plugin->txt('is_anonymized'), 'is_anonymized');
		$anonymize->setInfo($plugin->txt('is_anonymized_info'));
		$a_form->addItem($anonymize);

		$is_public = new ilCheckboxInputGUI($plugin->txt('is_public'), 'is_public');
		$is_public->setInfo($plugin->txt('is_public_info'));
		$a_form->addItem($is_public);

		$chronology = new ilCheckboxInputGUI($plugin->txt('is_chronologic_settings'), 'is_chronologic');
		$chronology->setInfo($plugin->txt('is_chronologic_settings_info'));
		$a_form->addItem($chronology);

		$enable_comment = new ilCheckboxInputGUI($plugin->txt('enable_comment'), 'enable_comment');
		$enable_comment->setInfo($plugin->txt('enable_comment_info'));
        $enable_comment->setValue(1);
		$a_form->addItem($enable_comment);

        if($this->object->isMarkerActive()) {
            $marker_for_students = new ilCheckboxInputGUI($this->plugin->txt('marker_for_students'), 'marker_for_students');
            $marker_for_students->setInfo($this->plugin->txt('marker_for_students_info'));
            $a_form->addItem($marker_for_students);
        }

		$section = new ilFormSectionHeaderGUI();
		$section->setTitle($plugin->txt('questions'));
		$a_form->addItem($section);

		$repeat = new ilCheckboxInputGUI($plugin->txt('is_repeat'), 'is_repeat');
		$repeat->setInfo($plugin->txt('is_repeat_info'));
		$a_form->addItem($repeat);

		$section = new ilFormSectionHeaderGUI();
		$section->setTitle($plugin->txt('modal_section'));
		$a_form->addItem($section);

		$auto_resume = new ilCheckboxInputGUI($plugin->txt('auto_resume'), 'auto_resume');
		$auto_resume->setInfo($plugin->txt('auto_resume_info'));
		$auto_resume->setValue(1);
		$a_form->addItem($auto_resume);

		$fixed_modal = new ilCheckboxInputGUI($plugin->txt('fixed_modal'), 'fixed_modal');
		$fixed_modal->setInfo($plugin->txt('fixed_modal_info'));
		$fixed_modal->setValue(1);
		$a_form->addItem($fixed_modal);

        #$hidden_source = new ilHiddenInputGUI('source_id');
        #$hidden_source->setValue($this->object->getSourceId());
        #$a_form->addItem($hidden_source);

        $factory = new ilInteractiveVideoSourceFactory();
        $sources = $factory->getVideoSources();
        foreach($sources as $key => $source)
        {
            /** @var ilInteractiveVideoSourceGUI $gui */
            if($factory->isActive($source->getClass()))
            {
                $gui = $source->getGUIClass();
                $gui->getEditFormCustom($a_form, $this->object);
            }
        }
	}

	/**
	 * @param array $a_values
	 */
    protected function getEditFormCustomValues(array &$a_values): void
	{
        $first_save = false;
        if($this->object->getSourceId() === "") {
            $first_save = true;
        }

		$factory = new ilInteractiveVideoSourceFactory();
		$sources = $factory->getVideoSources();
		/** $source ilInteractiveVideoSource */
		foreach($sources as $key => $source)
		{
			/** @var ilInteractiveVideoSourceGUI $gui */
			if($factory->isActive($source->getClass()))
			{
				$gui = $source->getGUIClass();
				$gui->getEditFormCustomValues($a_values, $this->object);
			}
		}
		$a_values['is_anonymized']		= $this->object->isAnonymized();
		$a_values['is_repeat'] 			= $this->object->isRepeat();
		$a_values['is_public']			= $this->object->isPublic() ?? 1;
		$a_values["is_online"]			= $this->object->isOnline();
        $a_values["is_chronologic"]		= $this->object->isChronologic() ?? 0;
        if($first_save) {
            $a_values["is_chronologic"]		= 0;
        }
		$a_values["enable_comment"]		= $this->object->getEnableComment();
		$a_values["show_toolbar"]		= $this->object->getEnableToolbar();
		$a_values["show_toc_first"]		= $this->object->getShowTocFirst();
		$a_values["enable_comment_stream"]		= $this->object->getEnableCommentStream() ?? 1;
		$source_id = $this->object->getSourceId();
       # if($source_id === 'opc' || $source_id === '') {
            $get = $this->http->wrapper()->query();
            if($get->has('custom_video_id')){
                #$source_id = $get->retrieve('custom_video_id', $this->refinery->kindlyTo()->string());
                #$source_id = ilInteractiveVideoPlugin::stripSlashesWrapping($source_id);
                $source_id = 'opc';
           # }
        }
        if($source_id === '') {
            $factory = new ilInteractiveVideoSourceFactory();
            $source_id = $factory->getDefaultVideoSource();
        }

		$a_values['source_id']			= $source_id;
		$a_values['is_task']			= $this->object->getTaskActive();
		$a_values['task']				= $this->object->getTask();
		$a_values['auto_resume']		= $this->object->isAutoResumeAfterQuestion();
		$a_values['fixed_modal']		= $this->object->isFixedModal();
        $a_values["marker_for_students"]= $this->object->getMarkerForStudents();
        $a_values["layout_width"]       = $this->object->getLayoutWidth();
	}

	public function editProperties(): void
	{
	    global $DIC;

        if($this->object->getSourceId() === "") {
           # $this->ctrl->redirect($this, 'selectSource');
        }

        $get = $this->http->wrapper()->query();
        $customJS = '';
        if($get->has('xvid_custom_js')){
            $customJS = $get->retrieve('xvid_custom_js', $this->refinery->kindlyTo()->string());
            $customJS = ilInteractiveVideoPlugin::stripSlashesWrapping($customJS);
        }
        $DIC->ui()->mainTemplate()->addOnLoadCode('"' . $customJS . '"');
		$this->edit();
	}

	protected function getSubtitleDataAndFilesForJson(){
		$data = [];
		$subtitle_data = $this->object->getSubtitleData();
		$subtitle_files = $this->getSubtitleFiles();
		$dir  = $this->getPathForSubtitleFiles();

		if(is_array($subtitle_files) && count($subtitle_files) > 0) {
			foreach($subtitle_files as $key => $name){
				$track = new stdClass();
				$track->label = $subtitle_data[$name]['l'];
				$track->src = $dir . $name;
				$track->srclang = $subtitle_data[$name]['s'];
				$data[] = $track;
			}
		}
		return json_encode($data);
	}

	protected function getPathForSubtitleFiles(): string
	{
		return ilFileUtils::getWebspaceDir() . '/xvid/xvid_' . $this->object->getId() . '/subtitles/';
	}

    /**
     * @throws ilCtrlException
     */
    public function addSubtitle(): void
	{
		/**
		 * @var $ilTabs ilTabsGUI
		 */
		global $ilTabs, $tpl;

		$ilTabs->addSubTab('editProperties', $this->lng->txt('settings'), $this->ctrl->getLinkTarget($this, 'editProperties'));
		$ilTabs->addSubTab('addSubtitle', $this->plugin->txt('subtitle'), $this->ctrl->getLinkTarget($this, 'addSubtitle'));

		$ilTabs->activateTab('editProperties');
		$ilTabs->activateSubTab('addSubtitle');

		$ilCtrl = $this->ctrl;

		$form = new ilPropertyFormGUI();
		$form->setTarget("_top");
		$form->setFormAction($ilCtrl->getFormAction($this, "update"));
		$form->setTitle($this->plugin->txt("subtitle"));

		$file = new ilFileInputGUI($this->plugin->txt('subtitle'), 'subtitle');
		$file->setSuffixes(['vtt']);
		$form->addItem($file);

		$subtitle_data = $this->object->getSubtitleData();
		$subtitle_files = $this->getSubtitleFiles();

		if(is_array($subtitle_files) && count($subtitle_files) > 0) {
			foreach($subtitle_files as $name){
				$title = new ilNonEditableValueGUI();
				$title->setTitle($this->lng->txt('file'));
				$title->setValue($name);

				$short = new ilTextInputGUI($this->plugin->txt('short_title'), 's#' . $name);
				$short_title = '';
				if(array_key_exists($name, $subtitle_data)) {
					$short_title = $subtitle_data[$name]['s'];
				}
				$short->setValue($short_title);
				$short->setRequired(true);
				$title->addSubItem($short);

				$long = new ilTextInputGUI($this->plugin->txt('long_title'), 'l#' . $name);
				$long_title = '';
				if(array_key_exists($name, $subtitle_data)) {
					$long_title = $subtitle_data[$name]['l'];
				}
				$long->setValue($long_title);
				$title->addSubItem($long);

				$button = ilLinkButton::getInstance();
				$button->setCaption("remove");
				$ilCtrl->setParameterByClass('ilObjInteractiveVideoGUI', "remove_subtitle_file", $name);
				$remove_link = $ilCtrl->getLinkTargetByClass('ilObjInteractiveVideoGUI',  "confirmRemoveSubtitle");
				$ilCtrl->setParameterByClass('ilObjInteractiveVideoGUI', "remove_subtitle_file", "");
				$button->setUrl($remove_link);

				$title->setInfo($button->render());
				$form->addItem($title);
			}
		}


		$form->addCommandButton('postAddSubtitle', $this->lng->txt('save'));
		$form->addCommandButton('editProperties', $this->lng->txt('cancel'));
		$tpl->setContent($form->getHTML());
	}

	/**
	 * @return array<string, string>
	 */
	protected function getSubtitleFiles(): array{
		$sub_titles = [];
		$directory = $this->getPathForSubtitleFiles();

		if(file_exists($directory)) {
			if ($handle = opendir($directory)) {
				while (false !== ($entry = readdir($handle))) {
					if ($entry != "." && $entry != "..") {
						$sub_titles[$entry] = $entry;
					}
				}
			}
			closedir($handle);
		}

		return $sub_titles;
	}

    /**
     * @throws ilCtrlException
     */
	protected function removeSubtitle(): void{

        $post = $this->http->wrapper()->post();
        if($post->has('remove_subtitle_file'))
        {
            $filename = $post->retrieve('remove_subtitle_file', $this->refinery->kindlyTo()->string());
            $file = ilFileUtils::getWebspaceDir() . '/xvid/xvid_' . $this->object->getId() . '/subtitles/' . $filename;
            if(file_exists($file)) {
                unlink($file);
                $this->object->removeSubtitleData($filename);

                $this->tpl->setOnScreenMessage("success", $this->plugin->txt('subtitle_removed'), true);
                $this->ctrl->redirect($this, 'addSubtitle');

            }
        }
	}

    /**
     * @throws ilCtrlException
     */
    public function confirmRemoveSubtitle(): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs;

		$ilTabs->activateTab('editProperties');
		$ilTabs->activateSubTab('addSubtitle');
		$confirm = new ilConfirmationGUI();
		$confirm->setFormAction($this->ctrl->getFormAction($this, 'removeSubtitle'));
		$confirm->setHeaderText(ilInteractiveVideoPlugin::getInstance()->txt('sure_delete_subtitle'));
		$confirm->setConfirm($this->lng->txt('confirm'), 'removeSubtitle');
		$confirm->setCancel($this->lng->txt('cancel'), 'addSubtitle');

        $get = $this->http->wrapper()->query();
        if($get->has('remove_subtitle_file')){
            $filename = $get->retrieve('remove_subtitle_file', $this->refinery->kindlyTo()->string());
            $filename = ilInteractiveVideoPlugin::stripSlashesWrapping($filename);
        }
		$confirm->addItem('remove_subtitle_file', $filename, $filename);
		$tpl->setContent($confirm->getHTML());

	}

    /**
     * @throws ilCtrlException
     */
    public function postAddSubtitle(): void
	{
		if(array_key_exists('tmp_name', $_FILES['subtitle'])
			&& $_FILES['subtitle']['tmp_name'] != ''
			&& array_key_exists('name', $_FILES['subtitle'])
			&& $_FILES['subtitle']['name'] != ''
			&& file_exists($_FILES['subtitle']['tmp_name']))
		{
			$tmp_name = ilInteractiveVideoPlugin::stripSlashesWrapping($_FILES['subtitle']['tmp_name']);
			$file_name = ilInteractiveVideoPlugin::stripSlashesWrapping($_FILES['subtitle']['name']);
            $file_name = str_replace(' ', '_', $file_name);
			$part			= 'xvid_' . $this->object->getId() . '/subtitles/';
			$path			= xvidUtils::ensureFileSavePathExists($part);
			$new_file		= $path.$file_name;
			if(@copy($tmp_name, $new_file))
			{
				chmod($new_file, 0770);
			}

		}
		$data_short = [];
		$data_long  = [];

        $subtitle_files = $this->getSubtitleFiles();
		foreach ($subtitle_files as $name => $value) {
            $post_value = 'l#' . $name;
            $post_value = str_replace(".", '_', $post_value);
            if($this->http->wrapper()->post()->has($post_value)) {
                $value = $this->http->wrapper()->post()->retrieve($post_value, $this->refinery->kindlyTo()->string());
                $data_long = $this->fillDataForSubtitles($name, $value, $data_long);
            }

            $post_value = 's#' . $name;
            $post_value = str_replace(".", '_', $post_value);
            if($this->http->wrapper()->post()->has($post_value)) {
                $value = $this->http->wrapper()->post()->retrieve($post_value, $this->refinery->kindlyTo()->string());
                $data_short = $this->fillDataForSubtitles($name, $value, $data_short);
            }
		}
		$this->object->saveSubtitleData($data_short, $data_long);

		$this->addSubtitle();
	}

	/**
	 * @param $name
	 * @param $value
	 * @param $data
	 * @return bool|null|string|string[]
	 */
	protected function fillDataForSubtitles($name, $value, $data)
	{
		#$cut             = substr(, 2);
		$cut             = preg_replace('/_vtt$/', '.vtt', $name);
		$cut             = preg_replace('/_srt$/', '.srt', $cut);
		$data[$cut]      = $value;
		return $data;
	}

    /**ilMediaPoolPresentationGUI
     * @return ilPropertyFormGUI
     * @throws ilTemplateException
     * @throws ilSystemStyleException
     */
    protected function initEditForm(): ilPropertyFormGUI
	{
		$form = parent::initEditForm();
		$this->initEditCustomForm($form);
		return $form;
	}

	/**
	 * Overwriting this method is necessary to handle creation problems with the api
	 */
    public function save(): void
	{
		$this->saveObject();
	}

    /**
     * Overwriting this method is necessary to handle creation problems with the api
     * @throws ilCtrlException
     * @throws ilCtrlException
     */
    public function saveObject(): void
	{
		$plugin = ilInteractiveVideoPlugin::getInstance();

		try
		{
			parent::saveObject();
		}
		catch(Exception $e)
		{
			if(
				$plugin->txt($e->getMessage()) != '-' . $e->getMessage() . '-' &&
				$plugin->txt($e->getMessage()) != '-rep_robj_xvid_' . $e->getMessage() . '-'
			)
			{
                $this->tpl->setOnScreenMessage("failure", $plugin->txt($e->getMessage()), true);
			}
			else
			{
                $this->tpl->setOnScreenMessage("failure", $e->getMessage(), true);
			}
            $get = $this->http->wrapper()->query();
            if($get->has('ref_id')){
                $ref_id = $get->retrieve('ref_id', $this->refinery->kindlyTo()->int());
            }
			$this->ctrl->setParameterByClass('ilrepositorygui', 'ref_id', $ref_id);
			$this->ctrl->redirectByClass('ilrepositorygui');
		}
	}

	protected function selectSource($a_form = null)
	{
        if($a_form === null) {
            $a_form = new ilPropertyFormGUI();
        }

        $plugin = ilInteractiveVideoPlugin::getInstance();
        $factory = new ilInteractiveVideoSourceFactory();
        $sources = $factory->getVideoSources();

        $item_group = new ilRadioGroupInputGUI($plugin->txt('source'), 'source_id');

        $non_active = true;
        foreach($sources as $key => $source)
        {
            /** @var ilInteractiveVideoSourceGUI $gui */
            if($factory->isActive($source->getClass()))
            {
                $op = new ilRadioOption($plugin->txt($source->getId()), $source->getId());
                $gui= $source->getGUIClass();
                $gui->getForm($op, $this->obj_id);
                $item_group->addOption($op);
                $non_active = false;
            }
        }

        $item_group->setValue($factory->getDefaultVideoSource());
        if($non_active)
        {
            $this->tpl->setOnScreenMessage("failure", ilInteractiveVideoPlugin::getInstance()->txt('at_least_one_source'), true);
        }
        $a_form->addItem($item_group);
        return $a_form;
	}

    protected function updateSource(){
        global $DIC;

        $request = $DIC->http()->request();
        $form = $this->selectSource();
        $type = null;
        $input = null;

        if ($request->getMethod() === "POST") {
            $form = $form->withRequest($request);
            $result = $form->getData();
            $source_id = 1;
            if(isset($result['iv_source'][$source_id]['source_type'])) {
                $type = $result['iv_source'][$source_id]['source_type'] ?: '';
                $input = $result['iv_source'][$source_id]['input'] ?: '';
            }
            $this->object->setSourceId($type);
            $this->object->update();

            if($type !== null) {
                $this->ctrl->redirectByClass(__CLASS__, "");
            }
        }
    }
    /**
     * @throws ilCtrlException
     * @throws ilCtrlException
     * @see ilDesktopItemHandling::addToDesk()
     */
    public function addToDeskObject(): void
	{
		/**
		 * @var $ilSetting ilSetting
		 */
		global $ilSetting;

		if((int)$ilSetting->get('disable_my_offers'))
		{
			$this->ctrl->redirect($this);
			return;
		}

		ilDesktopItemGUI::addToDesktop();
        $this->tpl->setOnScreenMessage("success", $this->lng->txt('added_to_desktop'), true);
		$this->ctrl->redirect($this);
	}

    /**
     * @throws ilCtrlException
     * @throws ilCtrlException
     * @see ilDesktopItemHandling::removeFromDesk()
     */
    public function removeFromDeskObject(): void
	{
		/**
		 * @var $ilSetting ilSetting
		 */
		global $ilSetting;

		if((int)$ilSetting->get('disable_my_offers'))
		{
			$this->ctrl->redirect($this);
			return;
		}

		ilDesktopItemGUI::removeFromDesktop();
        $this->tpl->setOnScreenMessage("success", $this->lng->txt('removed_from_desktop'), true);
		$this->ctrl->redirect($this);
	}

    /**
     * @param string|null $sub_type
     * @param int|null    $sub_id
     * @return ilObjectListGUI|ilObjInteractiveVideoListGUI|null
     */
    protected function initHeaderAction(?string $sub_type = null, ?int $sub_id = null): ?ilObjectListGUI
	{
        return parent::initHeaderAction();
	}

    /**
     * @throws ilCtrlException
     */
    protected function setTabs(): void
	{
		/**
		 * @var $ilTabs   ilTabsGUI
		 * @var $ilAccess ilAccessHandler
		 */
		global $ilTabs, $ilAccess, $ilCtrl;

		if($ilAccess->checkAccess('read', '', $this->object->getRefId()))
		{
			$ilTabs->addTab('content', $this->lng->txt('content'), $this->ctrl->getLinkTarget($this, 'showContent'));
		}

        $this->tabs_gui->addTab(
            'info',
            $this->lng->txt('info_short'),
            $this->ctrl->getLinkTargetByClass(ilInfoScreenGUI::class)
        );

		if($ilAccess->checkAccess('write', '', $this->object->getRefId()))
		{
			$ilTabs->addTab('editProperties', $this->lng->txt('settings'), $this->ctrl->getLinkTarget($this, 'editProperties'));
			if(in_array($ilCtrl->getCmd(), ['editProperties', 'update'], true))
			{
				$ilTabs->addSubTab('editProperties', $this->lng->txt('settings'), $this->ctrl->getLinkTarget($this, 'editProperties'));
				if( $this->object->getSourceId() !== '' && ! $this->object->getVideoSourceObject($this->object->getSourceId())->hasOwnPlayer()) {
					$ilTabs->addSubTab('addSubtitle', $this->plugin->txt('subtitle'), $this->ctrl->getLinkTarget($this, 'addSubtitle'));
				}
			}
		}

		if($ilAccess->checkAccess('write', '', $this->object->getRefId()))
		{
			$ilTabs->addTab('editComments', ilInteractiveVideoPlugin::getInstance()->txt('questions_comments'), $this->ctrl->getLinkTarget($this, 'editComments'));
		}
		else if($ilAccess->checkAccess('read', '', $this->object->getRefId()))
		{
			$ilTabs->addTab('editComments', ilInteractiveVideoPlugin::getInstance()->txt('questions_comments'), $this->ctrl->getLinkTarget($this, 'editMyComments'));
		}

        if($ilAccess->checkAccess('read', '', $this->object->getRefId()))
        {
            $ilTabs->addTab('results', ilInteractiveVideoPlugin::getInstance()->txt('results'), $this->ctrl->getLinkTarget($this, 'showMyResults'));
        }
		if(! $this->object instanceof ilObjRootFolder) {
            if(ilLearningProgressAccess::checkAccess($this->object->getRefId()))
            {
                if($this->checkPermissionBool('write') || $this->checkPermissionBool('read_learning_progress'))
                {
                    if(method_exists($this->object, 'getLearningProgressMode') && $this->object->getLearningProgressMode() != ilObjInteractiveVideo::LP_MODE_DEACTIVATED)
                    {
                        $ilTabs->addTab('learning_progress', $this->lng->txt('learning_progress'), $this->ctrl->getLinkTargetByClass('ilInteractiveVideoLearningProgressGUI', 'showLpUsers'));
                    }
                    else
                    {
                        $ilTabs->addTab('learning_progress', $this->lng->txt('learning_progress'), $this->ctrl->getLinkTargetByClass('ilInteractiveVideoLearningProgressGUI', 'showLPSettings'));
                    }
                }
                else if($this->checkPermissionBool('read') && $this->object->getLearningProgressMode() != ilObjInteractiveVideo::LP_MODE_DEACTIVATED)
                {
                    $ilTabs->addTab('learning_progress', $this->lng->txt('learning_progress'), $this->ctrl->getLinkTargetByClass('ilInteractiveVideoLearningProgressGUI', 'showLPUserDetails'));
                }
            }
            if($ilAccess->checkAccess('write', '', $this->object->getRefId()))
            {
                $ilTabs->addTab('export', $this->lng->txt('export'), $this->ctrl->getLinkTargetByClass('ilInteractiveVideoExportGUI', ''));
            }
        }


		$this->addPermissionTab();
	}

    /**
     * @throws ilCtrlException
     */
    public function setSubTabs(string $a_tab): void
	{
		/**
		 * @var $ilTabs   ilTabsGUI
		 * @var $ilAccess ilAccessHandler
		 */
		global $ilTabs, $ilAccess;
		$plugin = ilInteractiveVideoPlugin::getInstance();

        if ($a_tab == 'editComments') {
            if ($ilAccess->checkAccess('write', '', $this->object->getRefId())) {
                $ilTabs->addSubTab('editComments', $plugin->txt('questions_comments_sub_tab'),
                    $this->ctrl->getLinkTarget($this, 'editComments'));
            }
            $ilTabs->addSubTab('editMyComments', $plugin->txt('my_comments'),
                $this->ctrl->getLinkTarget($this, 'editMyComments'));
        }
	}
	/**
	 * Public wrapper for permission checks
	 */
	public function hasPermission(string $permission): bool
	{
		return $this->checkPermissionBool($permission);
	}

    /**
     * @param string $permission
     */
	public function ensurePermission(string $permission): void
	{
		$this->checkPermission($permission);
	}

    /**
     * @param array $permissions
     * @return bool
     */
	public function ensureAtLeastOnePermission(array $permissions)
	{
		foreach ($permissions as $permission) {
			if($this->checkPermissionBool($permission)) {
				return true;
			}
		}
		// Since all $permissions returned false, this checkPermission() will lead to general behaviour of redirecting and sending failure
		$this->checkPermission($permission);
	}

	public function getPluginInstance(): ilPlugin
	{
		return ilInteractiveVideoPlugin::getInstance();
	}

#region COMMENTS

    /**
     * @throws ilTemplateException
     */
	public function postComment(): void
	{
		/**
		 * @var $ilUser ilObjUser
		 */
		global $ilUser;
        $post = $this->http->wrapper()->post();
        if($post->has('comment_text')) {
            $comment_text = $post->retrieve('comment_text', $this->refinery->kindlyTo()->string());
            if(!strlen(trim(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_text)))){
                $this->tpl->setOnScreenMessage("failure", ilInteractiveVideoPlugin::getInstance()->txt('missing_comment_text'));
                $this->showContent();
                return;
            }
        }

        if($post->has('comment_time')) {
            $comment_time = $post->retrieve('comment_time', $this->refinery->kindlyTo()->float());
            if(!strlen(trim(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_time)))){
                $this->tpl->setOnScreenMessage("failure", ilInteractiveVideoPlugin::getInstance()->txt('missing_stopping_point'));
                $this->showContent();
                return;
            }
        }

        if($post->has('comment_time_end')) {
            $seconds_end = $post->retrieve('comment_time_end', $this->refinery->kindlyTo()->float());
        } else {
            $seconds_end = 0;
        }

		$comment = new ilObjComment();
		$comment->setObjId($this->object->getId());
		$comment->setUserId($ilUser->getId());
		$comment->setCommentText(trim($comment_text));
		$comment->setCommentTime((int) $comment_time);
        if($post->has('is_table_of_content')) {
            $is_table_of_content = $post->retrieve('is_table_of_content', $this->refinery->kindlyTo()->int());
        } else {
            $is_table_of_content = 0;
        }
		$comment->setIsTableOfContent($is_table_of_content);
		$comment->setCommentTimeEnd((int) $seconds_end);

        if($post->has('is_reply_to')) {
            $comment->setIsReplyTo($post->retrieve('is_reply_to', $this->refinery->kindlyTo()->int()));
        }

		if($ilUser->getId() == ANONYMOUS_USER_ID)
		{
			// NO private-flag for Anonymous!!
			$comment->setIsPrivate(0);
		}
		else
		{
			$is_private = 0;
            if($post->has('is_private')) {
                $private = $post->retrieve('is_private', $this->refinery->kindlyTo()->bool());
                $is_private = $private === true ? 1 : 0;
            }

			$comment->setIsPrivate($is_private );
		}

        if($post->has('marker')) {
            $marker = $post->retrieve('marker', $this->refinery->kindlyTo()->string());
        } else {
            $marker = '';
        }
        if($marker > 0)
        {
            $marker_clean = $this->cleanMarker($marker);
            $comment->setMarker($marker_clean);
            if($comment->getCommentTimeEnd() == 0)
            {
                $comment->setCommentTimeEnd($comment->getCommentTime() + 3 );
            }
        }
		$comment->create();
		$this->callExit();
	}

    /**
     * @param $marker
     * @return string|string[]
     */
    protected function cleanMarker(string $marker): string
    {
        $marker = '<svg>'.trim($marker).'</svg>';
        $marker = xvidUtils::secureSvg($marker);
        $marker = preg_replace( "/\r|\n|\t|<svg>|<\/svg>/", "", $marker );
        $marker = '<svg>'.trim($marker).'</svg>';
        return $marker;
    }

    /**
     * @throws ilCtrlException
     * @throws ilCtrlException
     */
    public function confirmDeleteComment(): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs, $DIC;

		$ilTabs->activateTab('editComments');
		$this->setSubTabs('editComments');
		$ilTabs->activateSubTab('editComments');

        $get = $this->http->wrapper()->query();
        $get_ids = [];
        if($get->has('tid_comment_id')) {
            $get_ids = $get->retrieve('tid_comment_id', $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->string()));
        }

        if ($get_ids === ['ALL_OBJECTS']) {
            if($this->access->checkAccess("write", "", $this->object->getRefId())) {
                $get_ids = array_keys($this->object->getCommentIdsByObjId($this->obj_id, true, true));
            }
            else {
                $temp_comments = $this->object->getCommentsTableDataByUserId(true);
                if(count($temp_comments) > 0) {
                    $get_ids = [];
                    foreach($temp_comments as $key => $row) {
                        foreach($row as $id => $value) {
                            if($id === 'comment_id') {
                                $get_ids[] = $value;
                            }
                        }
                    }
                }
            }
        }

        $cmd = '';
        if($get->has('cmd')) {
            $cmd = $get->retrieve('cmd', $this->refinery->kindlyTo()->string());
        }

        $origin_cmd = $cmd;
        if(($origin_cmd === '' || $origin_cmd === 'post') && $get->has('iv_return')) {
            $origin_cmd = $get->retrieve('iv_return', $this->refinery->kindlyTo()->string());
        }
        $return_cmd = ($origin_cmd === 'editMyComments') ? 'editMyComments' : 'editComments';

        if(!count($get_ids))
		{
            $this->tpl->setOnScreenMessage("failure", $this->lng->txt('select_one'), true);
            $this->ctrl->redirect($this, $return_cmd);
		}
		$confirm = new ilConfirmationGUI();

        if($get->has('iv_return')) {
            $iv_return = $get->retrieve('iv_return', $this->refinery->kindlyTo()->string());
            $DIC->ctrl()->setParameter($this, 'iv_return', $iv_return);
        }

        if($cmd !== 'post') {
            $DIC->ctrl()->setParameter($this, 'iv_return', $cmd);
        }
		$confirm->setFormAction($this->ctrl->getFormAction($this, 'deleteComment'));
		$confirm->setHeaderText(ilInteractiveVideoPlugin::getInstance()->txt('sure_delete_comment'));
		$confirm->setConfirm($this->lng->txt('confirm'), 'deleteComment');

        $confirm->setCancel($this->lng->txt('cancel'), $return_cmd);

		$allowed_ids = $this->filterDeletableCommentIds($get_ids);
		if ($allowed_ids === []) {
			$this->tpl->setOnScreenMessage("failure", ilInteractiveVideoPlugin::getInstance()->txt('invalid_comment_ids'), true);
			$this->ctrl->redirect($this, $return_cmd);
			return;
		}

		foreach($allowed_ids as $comment_id)
		{
		    $texts = $this->object->getCommentTextById($comment_id);
		    if(strlen($texts['title']) > 0){
		        $text = $texts['title'];
            } else {
                $text = $texts['text'];
            }
			$confirm->addItem('comment_id[]', $comment_id, $text);
		}

		$tpl->setContent($confirm->getHTML());
	}

	public function deleteComment(): void
	{
        $post = $this->http->wrapper()->post();
        $post_ids = [];
        if($post->has('comment_id')) {
            $post_ids = $post->retrieve('comment_id', $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->int()));
        }
		if(!count($post_ids)) {
            $this->tpl->setOnScreenMessage("failure", $this->lng->txt('select_one'));
            $get = $this->http->wrapper()->query();
            if($get->has('iv_return') && $get->retrieve('iv_return', $this->refinery->kindlyTo()->string()) === 'editMyComments') {
                $this->editMyComments();
            } else {
                $this->editComments();
            }
			return;
		}

		$allowed_ids = $this->filterDeletableCommentIds($post_ids);
		if ($allowed_ids === []) {
            $this->tpl->setOnScreenMessage("failure", ilInteractiveVideoPlugin::getInstance()->txt('invalid_comment_ids'), true);
		}
		else
		{
			$this->object->deleteComments($allowed_ids, (int) $this->obj_id);
            $this->tpl->setOnScreenMessage("success", ilInteractiveVideoPlugin::getInstance()->txt('comments_successfully_deleted'));
		}

        $get = $this->http->wrapper()->query();
        $cmd = '';
        if($get->has('iv_return')) {
            $cmd = $get->retrieve('iv_return', $this->refinery->kindlyTo()->string());
        }

        if($cmd === 'editMyComments') {
            $this->editMyComments();
        } else {
            $this->editComments();
        }

	}

    /**
     * @return ilPropertyFormGUI
     * @throws ilCtrlException
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
	private function initCommentForm(): ilPropertyFormGUI
	{
		/**
		 * $ilUser ilObjUser
		 */
		global $ilUser, $DIC;
		$plugin = ilInteractiveVideoPlugin::getInstance();
        $post = $this->http->wrapper()->post();
		$form = new ilPropertyFormGUI();

        $this->addJavascriptAndCSSToTemplate($DIC->ui()->mainTemplate());

		$form->setFormAction($this->ctrl->getFormAction($this, 'insertComment'));
        if($this->object->isMarkerActive()) {
            $form->setTitle($plugin->txt('insert_comment'));
        } else {
            $form->setTitle($plugin->txt('insert_comment_only'));
        }
		$this->appendCkEditorMathJaxSupportToForm($form);
		$section_header = new ilFormSectionHeaderGUI();
		$section_header->setTitle($plugin->txt('general'));
		$form->addItem($section_header);

		$title = new ilTextInputGUI($this->lng->txt('title'), 'comment_title');
        if($post->has('comment_title'))
        {
            $text = $post->retrieve('comment_title', $this->refinery->kindlyTo()->string());
            $title->setValueByArray(['comment_title' => $text]);
        } else {
            $title->setValueByArray(['comment_title' => '']);
        }
		$form->addItem($title);

		$time = new ilInteractiveVideoTimePicker($this->lng->txt('time'), 'comment_time');

		if($post->has('comment_time'))
		{
			$time_string = $post->retrieve('comment_time', $this->refinery->kindlyTo()->string());
            $time->setValueByArray(['comment_time' => $time_string]);
		} else {
            $time->setValueByArray(['comment_time' => 0]);
        }

		$form->addItem($time);

		$time_end = new ilInteractiveVideoTimePicker($plugin->txt('time_end'), 'comment_time_end');

        if($post->has('comment_time_end'))
		{
            $seconds = $post->retrieve('comment_time_end', $this->refinery->kindlyTo()->string());
            $time_end->setValueByArray(['comment_time_end' => $seconds]);
        } else {
            $time_end->setValueByArray(['comment_time_end' => 0]);
        }
		$form->addItem($time_end);

		if($ilUser->getId() != ANONYMOUS_USER_ID)
		{
			$is_private = new ilCheckboxInputGUI($plugin->txt('is_private_comment'), 'is_private');

			$form->addItem($is_private);
		}

		$section_header = new ilFormSectionHeaderGUI();
		$section_header->setTitle($plugin->txt('comment'));
		$form->addItem($section_header);

		$comment = xvidUtils::constructTextAreaFormElement('comment', 'comment_text');
		$comment->setRequired(true);
        if($post->has('comment_text'))
        {
            $text = $post->retrieve('comment_text', $this->refinery->kindlyTo()->string());
            $comment->setValueByArray(['comment_text' => $text]);
        } else {
            $comment->setValueByArray(['comment_text' => '']);
        }
		$form->addItem($comment);
		/** tags are deactivated for the moment
		$tags = new ilTextAreaInputGUI($plugin->txt('tags'), 'comment_tags');
		$form->addItem($tags);
		 **/
		$frm_id = new ilHiddenInputGUI('comment_id');
		$form->addItem($frm_id);
		$fake_marker = new ilHiddenInputGUI('fake_marker');
		$form->addItem($fake_marker);

		return $form;
	}

    /**
     * @throws ilCtrlException
     * @throws ilTemplateException
     * @throws ilSystemStyleException
     */
    private function initChapterForm(): ilPropertyFormGUI
    {
        $plugin = ilInteractiveVideoPlugin::getInstance();

        $post = $this->http->wrapper()->post();
        $form = new ilPropertyFormGUI();
        $form->setFormAction($this->ctrl->getFormAction($this, 'insertComment'));
        $form->setTitle($plugin->txt('insert_chapter'));
        $this->appendCkEditorMathJaxSupportToForm($form);
        $section_header = new ilFormSectionHeaderGUI();
        $section_header->setTitle($plugin->txt('general'));
        $form->addItem($section_header);

        $title = new ilTextInputGUI($this->lng->txt('title'), 'comment_title');
        $title->setRequired(true);
        $form->addItem($title);

        $time = new ilInteractiveVideoTimePicker($this->lng->txt('time'), 'comment_time');
        if(isset($_POST['comment_time']))
        {
            $seconds = $_POST['comment_time'];
            $time->setValueByArray(['comment_time' => $seconds]);
        }
        #$time->setShowTime(true);
        #$time->setShowSeconds(true);

        $form->addItem($time);

        $section_header = new ilFormSectionHeaderGUI();
        $section_header->setTitle($plugin->txt('comment'));
        $form->addItem($section_header);

        $comment = xvidUtils::constructTextAreaFormElement('comment', 'comment_text');
        $form->addItem($comment);

        $frm_id = new ilHiddenInputGUI('comment_id');
        $form->addItem($frm_id);

        $is_toc = new ilHiddenInputGUI('is_table_of_content');
        $is_toc->setValue(1);
        $form->addItem($is_toc);
        return $form;
    }

	/**
	 *
	 */
	public function showTutorInsertChapterForm(): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs;

		$this->setSubTabs('editComments');

		$ilTabs->activateTab('editComments');
		$ilTabs->activateSubTab('editComments');

		$form = $this->initChapterForm();
        $form->setValuesByArray($this->getChapterFomValues(), true);
        $my_tpl = $this->getCommentTemplate();
		$form->addCommandButton('insertTutorChapter', $this->lng->txt('insert'));
		$form->addCommandButton('cancelComments', $this->lng->txt('cancel'));
        $this->addJavascriptAndCSSToTemplate($tpl);
        $my_tpl->setVariable('FORM',$form->getHTML());
        $tpl->setContent($my_tpl->get());
	}

    /**
     * @throws ilTemplateException
     */
    public function showTutorInsertCommentForm(): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs;

		$this->setSubTabs('editComments');

		$ilTabs->activateTab('editComments');
		$ilTabs->activateSubTab('editComments');

		$form = $this->initCommentForm();

		$form->addCommandButton('insertTutorComment', $this->lng->txt('insert'));
		$form->addCommandButton('cancelComments', $this->lng->txt('cancel'));

        $my_tpl = $this->getCommentTemplate();
        $my_tpl->setVariable('FORM',$form->getHTML());
        if($this->object->isMarkerActive()){
            $tpl->addOnLoadCode('il.InteractiveVideoOverlayMarker.checkForEditScreen();');
        }
        $this->addJavascriptAndCSSToTemplate($tpl);
        $tpl->setContent($my_tpl->get());
	}

    /**
     * @throws ilCtrlException
     */
    public function cancelComments(): void
	{
		$this->ctrl->redirect($this, 'editComments');
	}

    /**
     * @throws ilCtrlException
     * @throws ilException
     */
    public function editMyComments(): void
	{
        //
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs;

		$this->setSubTabs('editComments');

		$ilTabs->activateTab('editComments');
		$ilTabs->activateSubTab('editMyComments');

		$mathJaxSetting = new ilSetting('MathJax');
		if($mathJaxSetting->get('enable'))
		{
			$tpl->addJavaScript($mathJaxSetting->get('path_to_mathjax'));
		}
        $has_write = $this->access->checkAccess("write", "", $this->object->getRefId());
		$tbl = new ilInteractiveVideoCommentsTableGUI($this->obj_id, $this->parent_obj_type, $this->object, $has_write);
        $this->ctrl->setParameter($this, 'comment_id', null);
        $tbl->renderTable(ILIAS_HTTP_PATH . '/' . $this->ctrl->getLinkTarget($this, 'editMyComments'));
	}

    /**
     * @return void|null
     * @throws ilCtrlException
     * @throws ilTemplateException
     * @throws ilSystemStyleException
     */
	public function updateMyComment()
	{
		$form = $this->initCommentForm();
		if($form->checkInput())
		{
			$comment_id = $form->getInput('comment_id');
			if($comment_id > 0)
			{
				$this->objComment = new ilObjComment($comment_id);

			}
			$this->objComment->setCommentText($form->getInput('comment_text'));
			// $this->objComment->setCommentTags((string)$form->getInput('comment_tags'));
			$this->objComment->setCommentTitle((string)$form->getInput('comment_title'));
			$this->objComment->setInteractive(0);
			$this->objComment->setIsPrivate((int)$form->getInput('is_private'));
			$this->objComment->setIsTableOfContent((int)$form->getInput('is_table_of_content'));

            $comment_time     = $form->getInput('comment_time');
            $start_time = ilInteractiveVideoTimePicker::getSecondsFromString(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_time));
            $comment_time_end = $form->getInput('comment_time_end');
            $end_time = ilInteractiveVideoTimePicker::getSecondsFromString(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_time_end));
            if ($end_time > 0 && $start_time > $end_time) {
                $valid = false;
                $this->tpl->setOnScreenMessage("failure", $this->plugin->txt('endtime_warning'));
            }
            $this->objComment->setCommentTime($start_time);
            $this->objComment->setCommentTimeEnd($end_time);
			$this->objComment->update();

			if($comment_time_end <= $comment_time && $comment_time_end !== 0){
                $this->tpl->setOnScreenMessage("failure", $this->plugin->txt('endtime_warning'));
                $form->setValuesByPost();
                return $this->editMyComment($form);
            }

			$this->editMyComments();
		}
		else
		{
			$form->setValuesByPost();
			return $this->editMyComment($form);
		}
	}

    /**
     * @return array<int, int>
     */
    private function commentOwnersForCurrentObject(): array
    {
		$owners = [];
		foreach ($this->object->getCommentIdsByObjId($this->obj_id) as $comment_id => $user_id) {
			$owners[(int) $comment_id] = (int) $user_id;
		}
		return $owners;
    }

    private function commentBelongsToCurrentObject(int $comment_id): bool
    {
		return $comment_id > 0 && array_key_exists($comment_id, $this->commentOwnersForCurrentObject());
    }

    /**
     * @param list<int> $comment_ids
     * @return list<int>
     */
    private function filterDeletableCommentIds(array $comment_ids): array
    {
		$owners = $this->commentOwnersForCurrentObject();
		global $DIC;
		$current_user_id = (int) $DIC->user()->getId();
		$may_delete_any = $this->checkPermissionBool('write');
		$allowed = [];
		foreach ($comment_ids as $comment_id) {
			$comment_id = (int) $comment_id;
			$owner_id = $owners[$comment_id] ?? null;
			if ($current_user_id === ANONYMOUS_USER_ID || $owner_id === null || (!$may_delete_any && $owner_id !== $current_user_id)) {
				return [];
			}
			$allowed[] = $comment_id;
		}
		return $allowed;
    }

    /**
     * @throws ilCtrlException
     * @throws ilCtrlException
     */
    public function confirmDeleteMyComment(): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs;

        $post = $this->http->wrapper()->post();
		$ilTabs->activateTab('editComments');
		$this->setSubTabs('editComments');
		$ilTabs->activateSubTab('editMyComments');

        $post_ids = [];
        if($post->has('comment_id')) {
            $post_ids = $post->retrieve('comment_id', $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->int()));
        }

		$confirm = new ilConfirmationGUI();
		$confirm->setFormAction($this->ctrl->getFormAction($this, 'deleteMyComment'));
		$confirm->setHeaderText(ilInteractiveVideoPlugin::getInstance()->txt('sure_delete_comment'));
		$confirm->setConfirm($this->lng->txt('confirm'), 'deleteMyComment');
		$confirm->setCancel($this->lng->txt('cancel'), 'editMyComments');

		if ($post_ids === []) {
			$this->tpl->setOnScreenMessage("failure", $this->lng->txt('select_one'), true);
			$this->ctrl->redirect($this, 'editMyComments');
			return;
		}

		$allowed_ids = $this->filterDeletableCommentIds($post_ids);
		if ($allowed_ids === []) {
			$this->tpl->setOnScreenMessage("failure", ilInteractiveVideoPlugin::getInstance()->txt('invalid_comment_ids'), true);
			$this->ctrl->redirect($this, 'editMyComments');
			return;
		}

		foreach($allowed_ids as $comment_id)
		{
                $texts = $this->object->getCommentTextById($comment_id);
                if(strlen($texts['title']) > 0){
                    $text = $texts['title'];
                } else {
                    $text = $texts['text'];
                }
                $confirm->addItem('comment_id[]', $comment_id, $text);
		}

		$tpl->setContent($confirm->getHTML());
	}

    /**
     * @throws ilCtrlException
     * @throws ilCtrlException
     */
    public function deleteMyComment(): void
	{
		$plugin = ilInteractiveVideoPlugin::getInstance();

        $post = $this->http->wrapper()->post();
        $post_ids = [];
        if($post->has('comment_id')) {
            $post_ids = $post->retrieve('comment_id', $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->int()));
        }

		if ($post_ids === []) {
			$this->tpl->setOnScreenMessage("failure", $this->lng->txt('select_one'), true);
			$this->ctrl->redirect($this, 'editMyComments');
			return;
		}

		$allowed_ids = $this->filterDeletableCommentIds($post_ids);
		if ($allowed_ids === []) {
			$this->tpl->setOnScreenMessage("failure", $plugin->txt('invalid_comment_ids'), true);
			$this->ctrl->redirect($this, 'editMyComments');
			return;
		}

		$this->object->deleteComments($allowed_ids, (int) $this->obj_id);
		$this->tpl->setOnScreenMessage("success", $plugin->txt('comments_successfully_deleted'), true);
		$this->ctrl->redirect($this, 'editMyComments');
	}

	public function postTutorComment(): void
	{
		/**
		 * @var $ilUser ilObjUser
		 */
		global $ilUser;

        $post = $this->http->wrapper()->post();
        $comment_text = '';
        if($post->has('comment_text')) {
            $comment_text = $post->retrieve('comment_text', $this->refinery->kindlyTo()->string());
        }
		if(	!strlen(trim(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_text)))) {
            $this->tpl->setOnScreenMessage("failure", ilInteractiveVideoPlugin::getInstance()->txt('missing_comment_text'));
			$this->editComments();
			return;
		}

        $comment_time = null;
        if($post->has('comment_time')) {
            $comment_time = $post->retrieve('comment_time', $this->refinery->kindlyTo()->float());
        }
        $comment_time_end = null;
        if($post->has('comment_time_end')) {
            $comment_time_end = $post->retrieve('comment_time_end', $this->refinery->kindlyTo()->float());
        }
		if(!strlen(trim(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_time)))) {
            $this->tpl->setOnScreenMessage("failure", ilInteractiveVideoPlugin::getInstance()->txt('missing_stopping_point'));
			$this->editComments();
			return;
		}

		$comment = new ilObjComment();
		$comment->setObjId($this->object->getId());
		$comment->setUserId($ilUser->getId());
		$comment->setCommentText(trim(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_text)));
		$comment->setCommentTime((float)$comment_time);
		$comment->setCommentTimeEnd((float)$comment_time_end);
		$comment->setIsTutor(true);
		$comment->create();

		$current_time = $comment->getCommentTime();
		$this->editComments($current_time);
	}

    /**
     * @throws ilCtrlException
     * @throws ilTemplateException
     * @throws ilSystemStyleException
     */
	public function updateComment(): void
	{
        //
		$valid = false;
		$form = $this->initCommentForm();

		if($form->checkInput()) {
			$valid            = true;
			$comment_time     = $form->getInput('comment_time');
            $start_time = ilInteractiveVideoTimePicker::getSecondsFromString(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_time));
            $comment_time_end = $form->getInput('comment_time_end');
            $end_time = ilInteractiveVideoTimePicker::getSecondsFromString(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_time_end));
            if ($end_time > 0 && $start_time > $end_time) {
				$valid = false;
                $this->tpl->setOnScreenMessage("failure", $this->plugin->txt('endtime_warning'));
			}
			$comment_id = $form->getInput('comment_id');
			if ($comment_id > 0) {
				$this->objComment = new ilObjComment($comment_id);
			}
			$this->objComment->setCommentText($form->getInput('comment_text'));
			// $this->objComment->setCommentTags((string)$form->getInput('comment_tags'));
			$this->objComment->setCommentTitle((string)$form->getInput('comment_title'));
			$this->objComment->setInteractive(0);
			$this->objComment->setIsPrivate((int)$form->getInput('is_private'));
            $this->objComment->setIsTableOfContent((int)$form->getInput('is_table_of_content'));
            $this->objComment->setMarker($form->getInput('fake_marker'));

			$this->objComment->setCommentTime($start_time);
			$this->objComment->setCommentTimeEnd($end_time);
		}
		if($valid){
			$this->objComment->update();
            $this->editComments();
		}
		else
		{
			$form->setValuesByPost();
			$this->editComment($form);
		}
	}

    /**
     * @throws ilCtrlException
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
    public function updateChapter(): void
	{
		$valid = false;
		$form = $this->initChapterForm();

		if($form->checkInput()) {
            $valid = true;
            $comment_time = $form->getInput('comment_time');
            $comment_id = $form->getInput('comment_id');
            if ($comment_id > 0) {
                $this->objComment = new ilObjComment($comment_id);
            } else {
                $this->objComment = new ilObjComment();
            }

            $post = $this->http->wrapper()->post();
            $comment_title = '';
            $comment_time = '';
            $comment_text = '';
            $comment_id = '';

            if ($post->has('comment_title')) {
                $comment_title = $post->retrieve('comment_title', $this->refinery->kindlyTo()->string());
            }
            if ($post->has('comment_time')) {
                $seconds = $post->retrieve('comment_time', $this->refinery->kindlyTo()->string());
                $comment_time = ilInteractiveVideoTimePicker::getSecondsFromString(ilInteractiveVideoPlugin::stripSlashesWrapping($seconds));
                $this->objComment->setCommentTime($comment_time);
            }
            if ($post->has('comment_text')) {
                $comment_text = $post->retrieve('comment_text', $this->refinery->kindlyTo()->string());
            }
            if ($post->has('comment_id')) {
                $comment_id = $post->retrieve('comment_id', $this->refinery->kindlyTo()->string());
            }
            if ($comment_text !== '') {
                $this->objComment->setCommentText($comment_text);
            } else {
                $this->objComment->setCommentText($form->getInput('comment_text'));
            }

            if ($comment_title !== '') {
                $this->objComment->setCommentTitle($comment_title);
            } else {
                $this->objComment->setCommentTitle((string) $form->getInput('comment_title'));

                if ($comment_text !== '') {
                    $this->objComment->setCommentText($comment_text);
                } else {
                    $this->objComment->setCommentText($form->getInput('comment_text'));
                }

                $this->objComment->setInteractive(0);
                $this->objComment->setIsPrivate((int) $form->getInput('is_private'));
                $this->objComment->setIsTableOfContent((int) $form->getInput('is_table_of_content'));
            }
        }
        if ($valid) {
            $this->objComment->update();
            $this->editComments();
        } else {
            $form->setValuesByPost();
            $this->editChapter($form);
        }
	}

    /**
     * @throws ilWACException
     * @throws ilTemplateException
     * @throws ilCtrlException
     * @throws ilException
     * @throws ilSystemStyleException
     */
    public function editComments(int $current_time = 0): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs;
		$plugin = ilInteractiveVideoPlugin::getInstance();
		$this->setSubTabs('editComments');

		$ilTabs->activateTab('editComments');
		$ilTabs->activateSubTab('editComments');

		$video_tpl = new ilTemplate("tpl.edit_comment.html", true, true, $plugin->getDirectory());

		$video_tpl->setVariable('SCREEN_INFO', $plugin->txt('screen_info'));

		$object = new ilInteractiveVideoSourceFactoryGUI($this->object);
		$object->addPlayerElements($tpl);
		$player_id = ilInteractiveVideoUniqueIds::getInstance()->getNewId();
		$video_tpl->setVariable('VIDEO_PLAYER', $object->getPlayer($player_id)->get());

		$video_tpl->setVariable('FORM_ACTION', $this->ctrl->getFormAction($this,'showTutorInsertForm'));

		$this->objComment = new ilObjComment();
		$this->objComment->setObjId($this->object->getId());


        if($this->object->isMarkerActive()) {
            $video_tpl->setVariable('TXT_INS_COMMENT', $plugin->txt('insert_comment'));
        } else {
            $video_tpl->setVariable('TXT_INS_COMMENT', $plugin->txt('insert_comment_only'));
        }

		$video_tpl->setVariable('PLAYER_ID', $player_id);
		$video_tpl->setVariable('TXT_INS_QUESTION', $plugin->txt('insert_question'));
		$video_tpl->setVariable('TXT_INS_CHAPTER', $plugin->txt('insert_chapter'));

		$modal = ilInteractiveVideoModalExtension::getInstance();
		$modal->setId('ilQuestionModal_' . $player_id);
		$modal->setBody('');
		$video_tpl->setVariable("MODAL_QUESTION_OVERLAY", $modal->getHTML());

		$video_tpl->setVariable('POST_COMMENT_URL', $this->ctrl->getLinkTarget($this, 'postTutorComment', ''));

		$video_tpl->setVariable('CONFIG', $this->initPlayerConfig($player_id, $this->object->getSourceId(),true));

        $has_write = $this->access->checkAccess("write", "", $this->object->getRefId());
        $tbl = new ilInteractiveVideoAllCommentsTableGUI($this->obj_id, $this->parent_obj_type, $this->object, $has_write, 'editComment');
        $this->ctrl->setParameter($this, 'comment_id', null);
        $table = $tbl->renderTable(ILIAS_HTTP_PATH . '/' . $this->ctrl->getLinkTarget($this, 'editComments'), true);
        $video_tpl->setVariable('TABLE', $table);
        $tpl->setContent($video_tpl->get());
	}

	/**
	 *
	 */
	public function insertTutorComment(): void
	{
		$this->insertComment(1);
	}

	/**
	 *
	 */
	public function insertTutorChapter(): void
	{
		$this->insertComment(1, true);
	}

    /**
     * @param int  $is_tutor
     * @param bool $is_chapter
     * @param bool $ajax
     * @throws ilCtrlException
     * @throws ilTemplateException
     * @throws ilSystemStyleException
     */
	private function insertComment(int $is_tutor = 0, bool $is_chapter = false, bool $ajax = false): void
	{
	    if($is_chapter) {
            $form = $this->initChapterForm();
        } else {
            $form = $this->initCommentForm();
        }
        $this->objComment = new ilObjComment();

        if($form->checkInput())
		{
            $comment_time		= $form->getInput('comment_time');
            $start_time = ilInteractiveVideoTimePicker::getSecondsFromString(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_time));
            $this->objComment->setCommentTime($start_time);
            $comment_time_end	= $form->getInput('comment_time_end');
            $end_time = ilInteractiveVideoTimePicker::getSecondsFromString(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_time_end));
            $this->objComment->setCommentTimeEnd($end_time);
            if($end_time > 0 && $start_time > $end_time) {
                $form->setValuesByPost();
                $this->tpl->setOnScreenMessage("failure", $this->plugin->txt('endtime_warning'),true);
                if($is_chapter === true) {
                    $this->editChapter();
                    return;
                }
                $this->showTutorInsertCommentForm();
                #$this->ctrl->redirect($this, 'showTutorInsertCommentForm');
                return;
            }

			$this->objComment->setObjId($this->object->getId());
			$this->objComment->setCommentText($form->getInput('comment_text'));
			$this->objComment->setIsTableOfContent($is_chapter);
			$this->objComment->setInteractive(0);

			// $this->objComment->setCommentTags((string)$form->getInput('comment_tags'));
			$this->objComment->setCommentTitle((string)$form->getInput('comment_title'));
			$this->objComment->setIsPrivate((int)$form->getInput('is_private'));
			$this->objComment->setIsTableOfContent((int)$form->getInput('is_table_of_content'));

			// calculate seconds

			$this->objComment->setIsTutor($is_tutor);
            $fake_marker	= $form->getInput('fake_marker');
            if(strlen($fake_marker) > 0)
            {
                $this->objComment->setMarker($fake_marker);
                if( $this->objComment->getCommentTimeEnd() == 0)
                {
                    $this->objComment->setCommentTimeEnd( $this->objComment->getCommentTime() + 3 );
                }
            } else {
                $this->objComment->setMarker('');
            }
			$this->objComment->create();
            $this->tpl->setOnScreenMessage("success", $this->lng->txt('saved_successfully'));
            $this->redirectToShowContentOrEditComments($ajax);
		}
		else
		{
			$form->setValuesByPost();
            $this->tpl->setOnScreenMessage("failure", $this->lng->txt('err_check_input'),true);
			if($is_chapter === true) {
                $this->showTutorInsertChapterForm();
                return;
            }
			#$this->ctrl->redirect($this, 'showTutorInsertCommentForm');
            $this->showTutorInsertCommentForm();
		}

	}

    /**
	 * @param \ilPropertyFormGUI $form
	 * @throws ilCtrlException
	 * @throws ilTemplateException
	 * @throws ilSystemStyleException
	 */
	public function editMyComment(ilPropertyFormGUI $form = NULL): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs;

		$ilTabs->activateTab('editComments');
		$this->setSubTabs('editComments');
		$ilTabs->activateSubTab('editMyComments');

		if(!($form instanceof ilPropertyFormGUI))
		{
			$form = $this->initCommentForm();
			$form->setValuesByArray($this->getCommentFormValues(), true);
		}

		$form->setFormAction($this->ctrl->getFormAction($this, 'updateMyComment'));
		$form->setTitle(ilInteractiveVideoPlugin::getInstance()->txt('edit_comment'));

		$form->addCommandButton('updateMyComment', $this->lng->txt('save'));
		$form->addCommandButton('editMyComments', $this->lng->txt('cancel'));

        $tpl->addOnLoadCode('il.InteractiveVideoEditor.createInstance("comment_text");');
		$tpl->setContent($form->getHTML());
	}

    /**
	 * @param \ilPropertyFormGUI $form
	 * @throws ilCtrlException
	 * @throws ilTemplateException
	 * @throws ilSystemStyleException
	 */
	public function editComment(ilPropertyFormGUI $form = NULL): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs, $DIC;

		$ilTabs->activateTab('editComments');
		if(!($form instanceof ilPropertyFormGUI))
		{
			$form = $this->initCommentForm();
            $comments = $this->getCommentFormValues();
            if($comments !== null) {
                $form->setValuesByArray($comments, true);
            }
		}

        $this->addJavascriptAndCSSToTemplate($DIC->ui()->mainTemplate());
		$form->setFormAction($this->ctrl->getFormAction($this, 'updateComment'));
		$form->setTitle(ilInteractiveVideoPlugin::getInstance()->txt('edit_comment'));
		$form->addCommandButton('updateComment', $this->lng->txt('save'));
        if($this->access->checkAccess("write", "", $this->object->getRefId())) {
            $form->addCommandButton('editComments', $this->lng->txt('cancel'));
        }
        else {
            $form->addCommandButton('editMyComments', $this->lng->txt('cancel'));
        }
        $my_tpl = $this->getCommentTemplate();
        $my_tpl->setVariable('FORM',$form->getHTML());

        $tpl->addOnLoadCode('il.InteractiveVideoEditor.createInstance("comment_text");');
        if($this->object->isMarkerActive()){
            $tpl->addOnLoadCode('il.InteractiveVideoOverlayMarker.checkForEditScreen();');
        }
		$tpl->setContent($my_tpl->get());
	}

    /**
	 * @param \ilPropertyFormGUI $form
	 * @throws ilCtrlException
	 */
	public function editChapter(ilPropertyFormGUI $form = NULL): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs, $DIC;

		$ilTabs->activateTab('editComments');
        if(!($form instanceof ilPropertyFormGUI))
		{
			$form = $this->initChapterForm();
            $chapters = $this->getChapterFomValues();
            if($chapters !== null) {
                $form->setValuesByArray($chapters, true);
            }
		}
        $this->addJavascriptAndCSSToTemplate($DIC->ui()->mainTemplate());
		$form->setFormAction($this->ctrl->getFormAction($this, 'updateChapter'));
		$form->setTitle(ilInteractiveVideoPlugin::getInstance()->txt('edit_chapter'));
		$form->addCommandButton('updateChapter', $this->lng->txt('save'));
		$form->addCommandButton('editComments', $this->lng->txt('cancel'));
        $tpl->addOnLoadCode('il.InteractiveVideoEditor.createInstance("comment_text");');
        $my_tpl = $this->getCommentTemplate();
        $my_tpl->setVariable('FORM',$form->getHTML());
		$tpl->setContent($my_tpl->get());
	}

    /**
	 * @return array|null
     * @throws ilTemplateException
	 */
	private function getCommentFormValues(int $comment_id = 0)
	{
	    $values = [];
        $post = $this->http->wrapper()->post();
        $get = $this->http->wrapper()->query();
		if($comment_id === 0) {
            try {
                if($post->has('comment_id')) {
                    $comment_id = $post->retrieve('comment_id', $this->refinery->kindlyTo()->int());
                } elseif($get->has('comment_id')) {
                    $comment_id = $get->retrieve('comment_id', $this->refinery->kindlyTo()->int());
                }

            } catch (ConstraintViolationException $e) {
                    $comment_id = false;
                }
            if($comment_id === 0  || $comment_id === "null") {
                $this->tpl->setOnScreenMessage("failure", ilInteractiveVideoPlugin::getInstance()->txt('no_comment_id_given'), true);
                return $this->showContent();
            }
		}

		$comment_data				= $this->object->getCommentDataById($comment_id);
		$values['comment_id']		= $comment_data['comment_id'];
		$values['comment_time']		= ilInteractiveVideoTimePicker::getTimeStringFromSeconds($comment_data['comment_time']);
		$values['comment_time_end']	= ilInteractiveVideoTimePicker::getTimeStringFromSeconds($comment_data['comment_time_end']);
		$values['comment_text']		= $comment_data['comment_text'];
		$values['is_interactive']	= $comment_data['is_interactive'];
		$values['comment_title']	= $comment_data['comment_title'];
		$values['comment_tags']		= $comment_data['comment_tags'];
		$values['is_private']		= $comment_data['is_private'];
		$values['is_reply_to']      = $comment_data['is_table_of_content'];
		$values['is_table_of_content'] = $comment_data['is_table_of_content'];
		$values['fake_marker']      = strip_tags($comment_data['marker'], ['rect', 'ellipse', 'path', 'line', 'text']);

		return $values;
	}

    /**
     * @throws ilCtrlException
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
    private function getChapterFomValues(int $comment_id = 0)
	{
        $post = $this->http->wrapper()->post();
        $get = $this->http->wrapper()->query();
        if($comment_id === 0) {
            if($post->has('comment_id')) {
                $comment_id = $post->retrieve('comment_id', $this->refinery->kindlyTo()->string());
            } elseif($get->has('comment_id')) {
                $comment_id = $get->retrieve('comment_id', $this->refinery->kindlyTo()->string());
            } elseif($comment_id === 0  || $comment_id === "null")  {
                return [];
            } else {
                $comment_id = 0;
            }
        }
        $comment_title = '';
        $comment_time = '';
        $comment_text = '';
        $comment_data				= $this->object->getCommentDataById($comment_id);

        if ($post->has('comment_title')) {
            $comment_title = $post->retrieve('comment_title', $this->refinery->kindlyTo()->string());
        } elseif(isset($comment_data['comment_title'])) {
            $comment_title = $comment_data['comment_title'];
        }
        if ($post->has('comment_time')) {
            $seconds = $post->retrieve('comment_time', $this->refinery->kindlyTo()->string());
            $comment_time = ilInteractiveVideoPlugin::stripSlashesWrapping($seconds);
        } elseif(isset($comment_data['comment_time'])) {
            $comment_time = ilInteractiveVideoTimePicker::getTimeStringFromSeconds($comment_data['comment_time']);
        } else {
            $comment_time = 0;
        }
        if ($post->has('comment_text')) {
            $comment_text = $post->retrieve('comment_text', $this->refinery->kindlyTo()->string());
        } elseif(isset($comment_data['comment_text'])) {
            $comment_text = $comment_data['comment_text'];
        }
        if ($post->has('comment_id')) {
            $comment_id = $post->retrieve('comment_id', $this->refinery->kindlyTo()->string());
        } elseif(isset($comment_data['comment_id']) && $comment_data['comment_id'] !== "" && $comment_data['comment_id'] > 0) {
            $comment_id = $comment_data['comment_id'];
        } else {
            $comment_id = 0;
        }

		$values['comment_id']		= $comment_id;
		$values['comment_time']		= $comment_time;
        if(isset($comment_data['comment_time_end'])) {
            $values['comment_time_end']	= $comment_data['comment_time_end'];
        }

		$values['comment_text']		= $comment_text;
        if(isset($comment_data['is_interactive'])) {
            $values['is_interactive']	= $comment_data['is_interactive'];
        }

		$values['comment_title']	= $comment_title;
        if(isset($comment_data['comment_tags'])) {
            $values['comment_tags']		= $comment_data['comment_tags'];
        }

        if(isset($comment_data['is_private'])) {
            $values['is_private']		= $comment_data['is_private'];
        }

        if(isset($comment_data['is_table_of_content'])) {
            $values['is_table_of_content'] = $comment_data['is_table_of_content'];
        }


		return $values;
	}
#endregion
	#region QUESTIONS
	/**
	 * @throws ilCtrlException
	 * @throws ilSystemStyleException
	 * @throws ilTemplateException
	 */
	public function initQuestionForm(): \ilPropertyFormGUI
	{
		$plugin = ilInteractiveVideoPlugin::getInstance();
        $simple_question = new SimpleChoiceQuestionFormEditGUI($this->plugin, $this->object);
        $form = $simple_question->initQuestionForm();
        return $form;
	}

    /**
     * @param ilTextAreaInputGUI $form
     * @param string             $post_var
     * @throws ilCtrlException
     */
	protected function appendRepositorySelector(ilTextAreaInputGUI $form, string $post_var): void
	{
		$plugin = ilInteractiveVideoPlugin::getInstance();
		$this->ctrl->setParameterByClass('ilformpropertydispatchgui', 'postvar', $post_var);
		$explorer_gui = new ilInteractiveVideoSelectionExplorerGUI(
			['ilpropertyformgui', 'ilformpropertydispatchgui', 'ilInteractiveVideoRepositorySelectorInputGUI'],
			'handleExplorerCommand'
		);
		$explorer_gui->setId($post_var);

		$root_ref_id = new ilInteractiveVideoRepositorySelectorInputGUI(
			$plugin->txt($post_var),
			$post_var, $explorer_gui, false
		);

		$root_ref_id->setInfo($plugin->txt($post_var . '_info'));
		$form->addSubItem($root_ref_id);
	}

    /**
	 * @param \ilPropertyFormGUI $form
	 * @throws ilCtrlException
	 * @throws ilSystemStyleException
	 * @throws ilTemplateException
	 */
	public function showTutorInsertQuestionForm(ilPropertyFormGUI $form = NULL): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs;

		$ilTabs->activateTab('editComments');

		if(!($form instanceof ilPropertyFormGUI))
		{
			$form = $this->initQuestionForm();
			$this->appendCkEditorMathJaxSupportToForm($form);
		}

		$form->addCommandButton('insertQuestion', $this->lng->txt('insert'));
		$form->addCommandButton('editComments', $this->lng->txt('cancel'));
        $this->addJavascriptAndCSSToTemplate($tpl);
		$tpl->setContent($form->getHTML());
	}

    /**
     * @throws ilCtrlException
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
	public function insertQuestion(): void
	{
		$form = $this->initQuestionForm();

		if($form->checkInput())
		{
			$this->objComment = new ilObjComment();

			$this->objComment->setObjId($this->object->getId());
			$this->objComment->setCommentText($form->getInput('question_text'));
			$this->objComment->setInteractive(1);

			$this->objComment->setCommentTitle((string)$form->getInput('comment_title'));
			$this->objComment->setIsPrivate(0);

			// calculate seconds
			$comment_time = $form->getInput('comment_time');
            $start_time = ilInteractiveVideoTimePicker::getSecondsFromString(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_time));
            $this->objComment->setCommentTime($start_time);
			$comment_time_end = $form->getInput('comment_time_end');
            $end_time = ilInteractiveVideoTimePicker::getSecondsFromString(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_time_end));
            $this->objComment->setCommentTimeEnd($end_time);
			$this->objComment->setIsTutor(1);
            $this->objComment->setMarker('');
			$this->objComment->create();

			$this->performQuestionRefresh($this->objComment->getCommentId(), $form);

            $this->tpl->setOnScreenMessage("success", $this->lng->txt('saved_successfully'));
			$this->ctrl->redirect($this, 'editComments');
		}
		else
		{
			$form->setValuesByPost();
            $this->tpl->setOnScreenMessage("failure", $this->lng->txt('err_check_input'));
			$this->showTutorInsertQuestionForm($form);
		}
	}

    /**
	 * @param \ilPropertyFormGUI $form
	 * @throws ilCtrlException
	 * @throws ilSystemStyleException
	 * @throws ilTemplateException
	 */
	public function editQuestion(ilPropertyFormGUI $form = NULL): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs;

		$ilTabs->activateTab('editComments');

		if(!($form instanceof ilPropertyFormGUI))
		{
			$form = $this->initQuestionForm();
			$form->setValuesByArray($this->getQuestionFormValues(),true);
		}

		$this->getAnswerDefinitionsJSON();
        $this->addJavascriptAndCSSToTemplate($tpl);
		$form->addCommandButton('confirmUpdateQuestion', $this->lng->txt('update'));
		$form->addCommandButton('editComments', $this->lng->txt('cancel'));
		$tpl->setContent($form->getHTML());
	}

    /**
	 * @return mixed[]
	 * @throws ilTemplateException
	 */
	private function getQuestionFormValues(int $comment_id = 0): array
	{
	    $values = [];

        $post = $this->http->wrapper()->post();
        $get = $this->http->wrapper()->query();
        if($comment_id === 0) {
            try {
                if ($post->has('comment_id')) {
                    $comment_id = $post->retrieve('comment_id', $this->refinery->kindlyTo()->int());
                } elseif ($get->has('comment_id')) {
                    $comment_id = $get->retrieve('comment_id', $this->refinery->kindlyTo()->int());
                }

            } catch (ConstraintViolationException $e) {
                $comment_id = false;
            }
            if($comment_id === 0  || $comment_id === "null") {
                $this->tpl->setOnScreenMessage("failure", ilInteractiveVideoPlugin::getInstance()->txt('no_comment_id_given'), true);
            }
        }


		$comment_data				= $this->object->getCommentDataById((int)$comment_id);
		$values['comment_id']		= $comment_data['comment_id'];
		$values['comment_time']		= ilInteractiveVideoTimePicker::getTimeStringFromSeconds($comment_data['comment_time']);
		$values['comment_time_end']	= $comment_data['comment_time_end'];
		$values['comment_text']		= $comment_data['comment_text'];
		$values['is_interactive']	= $comment_data['is_interactive'];
		$values['comment_title']	= $comment_data['comment_title'];
		$values['comment_tags']		= $comment_data['comment_tags'];

		$question_data = $this->object->getQuestionDataById((int)$comment_id);

        if(isset($question_data['question_data'])) {
            $values['question_text']			= $question_data['question_data']['question_text'];
            $values['question_type']			= $question_data['question_data']['type'];
            $values['feedback_correct']			= $question_data['question_data']['feedback_correct'];
            $values['is_jump_correct']			= $question_data['question_data']['is_jump_correct'];
            $values['show_correct_icon']		= $question_data['question_data']['show_correct_icon'];
            $values['jump_correct_ts']			= ilInteractiveVideoTimePicker::getTimeStringFromSeconds((int) $question_data['question_data']['jump_correct_ts']);
            $values['feedback_one_wrong']		= $question_data['question_data']['feedback_one_wrong'];
            $values['show_response_frequency']	= $question_data['question_data']['show_response_frequency'];
            $values['show_best_solution']	    = $question_data['question_data']['show_best_solution'];
            $values['show_best_solution_text']  = $question_data['question_data']['show_best_solution_text'];
            $values['is_jump_wrong']			= $question_data['question_data']['is_jump_wrong'];
            $values['show_wrong_icon']			= $question_data['question_data']['show_wrong_icon'];
            $values['jump_wrong_ts']			= ilInteractiveVideoTimePicker::getTimeStringFromSeconds((int) $question_data['question_data']['jump_wrong_ts']);
            $values['limit_attempts']			= $question_data['question_data']['limit_attempts'];
            $values['repeat_question']			= $question_data['question_data']['repeat_question'];
            $values['compulsory_question']		= $question_data['question_data']['compulsory_question'];
            $values['feedback_correct_obj']		= $question_data['question_data']['feedback_correct_ref_id'];
            $values['feedback_wrong_obj']		= $question_data['question_data']['feedback_wrong_ref_id'];
            $values['show_comment_field']		= $question_data['question_data']['reflection_question_comment'];
            $values['neutral_type']				= $question_data['question_data']['neutral_answer'];
        }

		return $values;
	}

    /**
     * @throws ilCtrlException
     */
    public function confirmUpdateQuestion(): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs;
		$ilTabs->activateTab('editComments');

        $post = $this->http->wrapper()->post();

        if($post->has('comment_id')) {
            $comment_id = $post->retrieve('comment_id', $this->refinery->kindlyTo()->int());
        }
        if($post->has('comment_title')) {
            $comment_title = $post->retrieve('comment_title', $this->refinery->kindlyTo()->string());
        }
        if($post->has('question_text')) {
            $question_text = $post->retrieve('question_text', $this->refinery->kindlyTo()->string());
        }
        $comment_id = (int) ($comment_id ?? 0);
        $comment_title = (string) ($comment_title ?? '');
        $question_text = (string) ($question_text ?? '');
        if ($comment_id > 0 && !$this->commentBelongsToCurrentObject($comment_id)) {
            $this->tpl->setOnScreenMessage('failure', ilInteractiveVideoPlugin::getInstance()->txt('invalid_comment_ids'), true);
            $this->ctrl->redirect($this, 'editComments');
            return;
        }

		if($comment_id > 0 && $comment_title !== '' && $question_text !== '')
		{
            if(SimpleChoiceQuestion::answerExists($comment_id) ) {
                $this->existingAnswersForAnswerOptions();
                return;
            }
            $this->updateQuestion();
		}
		else
		{
            $form = $this->initQuestionForm();
            $form->checkInput();
            $form->setValuesByPost();
            $this->tpl->setOnScreenMessage("failure", $this->lng->txt('err_check_input'));
            $this->appendCkEditorMathJaxSupportToForm($form);
            $form->addCommandButton('confirmUpdateQuestion', $this->lng->txt('update'));
            $form->addCommandButton('editComments', $this->lng->txt('cancel'));
            $this->addJavascriptAndCSSToTemplate($tpl);
            $tpl->setContent($form->getHTML());
		}
	}

    private function existingAnswersForAnswerOptions() {
        /**
         * @var $tpl    ilTemplate
         * @var $ilTabs ilTabsGUI
         */
        global $tpl, $ilTabs;
        $form = $this->initQuestionForm();
        $form->checkInput();
        $confirm = new ilConfirmationGUI();
        $confirm->setFormAction($this->ctrl->getFormAction($this, 'updateQuestion'));
        $confirm->setHeaderText(ilInteractiveVideoPlugin::getInstance()->txt('sure_update_question'));

        $confirm->setCancel($this->lng->txt('cancel'), 'editComments');
        $confirm->setConfirm($this->lng->txt('update'), 'updateQuestion');
        global $DIC;
        $form = $DIC->http()->request()->getParsedBody();
        if (!is_array($form)) {
            $this->tpl->setOnScreenMessage('failure', $this->lng->txt('err_check_input'), true);
            $this->ctrl->redirect($this, 'editComments');
            return;
        }
        $form_values = [];
        foreach($form as $key=>$value)
        {
            //@todo .... very quick ... very dirty ....
            if($key != 'cmd' && $key !== 'form_values' && $key !== 'form_files')
            {
                $form_values[$key] = $value;
            }
        }
        $encoded_form_values = json_encode($form_values);
        if (!is_string($encoded_form_values)) {
            $this->tpl->setOnScreenMessage('failure', $this->lng->txt('err_check_input'), true);
            $this->ctrl->redirect($this, 'editComments');
            return;
        }
        $confirm->addHiddenItem('form_values', $encoded_form_values);
        $tpl->setContent($confirm->getHTML());
    }

    /**
     * @throws ilCtrlException
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
	public function updateQuestion(): void
	{
        global $DIC;
		$this->checkPermission('write');
		if ($DIC->http()->wrapper()->post()->has('form_values')) {
			$encoded = $DIC->http()->wrapper()->post()->retrieve(
				'form_values',
				$this->refinery->kindlyTo()->string()
			);
			$post = json_decode($encoded, true);
		} else {
			$post = $DIC->http()->request()->getParsedBody();
		}

		if(is_array($post))
		{
			$comment_id = (int) $this->getValueFromFormOrArray('comment_id', $post);
			if (!$this->commentBelongsToCurrentObject($comment_id)) {
				$this->tpl->setOnScreenMessage('failure', ilInteractiveVideoPlugin::getInstance()->txt('invalid_comment_ids'), true);
				$this->ctrl->redirect($this, 'editComments');
				return;
			}
			$this->objComment = new ilObjComment($comment_id);
			$this->objComment->setCommentText((string) $this->getValueFromFormOrArray('question_text', $post));
			$this->objComment->setInteractive((int) $this->getValueFromFormOrArray('is_interactive', $post));
			$this->objComment->setCommentTitle((string) $this->getValueFromFormOrArray('comment_title', $post));

			// calculate seconds
            $comment_time = (string) $this->getValueFromFormOrArray('comment_time', $post);
            $start_time = ilInteractiveVideoTimePicker::getSecondsFromString(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_time));
            $this->objComment->setCommentTime($start_time);

            $comment_time_end = (string) $this->getValueFromFormOrArray('comment_time_end', $post);
            $end_time = ilInteractiveVideoTimePicker::getSecondsFromString(ilInteractiveVideoPlugin::stripSlashesWrapping($comment_time_end));
            $this->objComment->setCommentTimeEnd($end_time);

			$this->objComment->update();

			$this->performQuestionRefresh($comment_id, $post);

            $this->tpl->setOnScreenMessage("success", $this->lng->txt('saved_successfully'));
			$this->editComments();
			return;
		}

		$this->tpl->setOnScreenMessage('failure', $this->lng->txt('err_check_input'), true);
		$this->ctrl->redirect($this, 'editComments');
	}

    /**
     * @param $comment_id
     * @param $form
     */
	private function performQuestionRefresh($comment_id, $form): void
	{
		$question    = new SimpleChoiceQuestion($comment_id);
		$question->setCommentId($comment_id);

        $question->setType((int)$this->getValueFromFormOrArray('question_type', $form));

		if (is_array($_FILES) && count($_FILES) > 0 && array_key_exists('question_image', $_FILES)) {
			$this->object->uploadImage($comment_id, $question, $_FILES['question_image']);
		}

		if (is_array($form)) {
			if (is_scalar($form['ffmpeg_thumb'] ?? null)) {
				$file = ilInteractiveVideoFFmpeg::moveSelectedImage($comment_id, $this->object->getId(), $form['ffmpeg_thumb']);
				$question->setQuestionImage($file);
			}
			if (array_key_exists('question_image_delete', $form)) {
				ilInteractiveVideoFFmpeg::removeSelectedImage($question->getQuestionImage());
				$question->setQuestionImage(null);
			}
		} elseif ($form instanceof ilPropertyFormGUI) {
			$ffmpeg_thumb = $form->getInput('ffmpeg_thumb');
			if ($ffmpeg_thumb) {
				$file = ilInteractiveVideoFFmpeg::moveSelectedImage($comment_id, $this->object->getId(), $ffmpeg_thumb);
				$question->setQuestionImage($file);
			}
			if ($form->getInput('question_image_delete')) {
				ilInteractiveVideoFFmpeg::removeSelectedImage($question->getQuestionImage());
				$question->setQuestionImage(null);
			}
		}

        $question->setQuestionText(ilInteractiveVideoPlugin::stripSlashesWrapping($this->getValueFromFormOrArray('question_text', $form)));
        $question->setFeedbackCorrect(ilInteractiveVideoPlugin::stripSlashesWrapping($this->getValueFromFormOrArray('feedback_correct', $form)));
        $question->setFeedbackOneWrong(ilInteractiveVideoPlugin::stripSlashesWrapping($this->getValueFromFormOrArray('feedback_one_wrong', $form)));

        if ($question->getType() !== 2) {
            $question->setLimitAttempts((int)$this->getValueFromFormOrArray('limit_attempts', $form));
        } else {
            $question->setLimitAttempts(0);
        }

        $question->setIsJumpCorrect((int)$this->getValueFromFormOrArray('is_jump_correct', $form));
        $question->setShowCorrectIcon((int)$this->getValueFromFormOrArray('show_correct_icon', $form));
        $question->setFeedbackCorrectId((int)$this->getValueFromFormOrArray('feedback_correct_obj', $form));
        $question->setFeedbackWrongId((int)$this->getValueFromFormOrArray('feedback_wrong_obj', $form));

        $correct_ts = $this->getValueFromFormOrArray('jump_correct_ts', $form);
        $question->setJumpCorrectTs(ilInteractiveVideoTimePicker::getSecondsFromString($correct_ts));

        $question->setIsJumpWrong((int)$this->getValueFromFormOrArray('is_jump_wrong', $form));
        $question->setShowWrongIcon((int)$this->getValueFromFormOrArray('show_wrong_icon', $form));
        $wrong_ts = $this->getValueFromFormOrArray('jump_wrong_ts', $form);
        $question->setJumpWrongTs(ilInteractiveVideoTimePicker::getSecondsFromString($wrong_ts));

        $question->setShowResponseFrequency((int)$this->getValueFromFormOrArray('show_response_frequency', $form));
        $question->setShowBestSolution((int)$this->getValueFromFormOrArray('show_best_solution', $form));
        $question->setShowBestSolutionText(ilInteractiveVideoPlugin::stripSlashesWrapping($this->getValueFromFormOrArray('show_best_solution_text', $form)));
        $question->setRepeatQuestion((int)$this->getValueFromFormOrArray('repeat_question', $form));
        $question->setCompulsoryQuestion((int)$this->getValueFromFormOrArray('compulsory_question', $form));
        $question->setReflectionQuestionComment((int)$this->getValueFromFormOrArray('show_comment_field', $form));
        $question->setNeutralAnswer((int)$this->getValueFromFormOrArray('neutral_type', $form));

        $question->deleteQuestionsIdByCommentId($comment_id);
        $qid = $question->create();
	}

    private function getValueFromFormOrArray(string $key, $form)
    {
        if(is_array($form)){
            if(array_key_exists($key, $form) && is_scalar($form[$key])){
                return $form[$key];
            }
        } elseif($form instanceof ilPropertyFormGUI) {
            return $form->getInput($key);
        }
        return '';
    }

    /**
     * @return string
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
	public function getAnswerDefinitionsJSON(): string
	{
        global $DIC;
        $cid = $DIC->http()->wrapper()->query()->retrieve('comment_id', $DIC->refinery()->kindlyTo()->int());
        $simple_choice = new SimpleChoiceQuestion($cid);
        $ajax_object   = new SimpleChoiceQuestionAjaxHandler();
		$question_id = $simple_choice->getQuestionId();
		$question = new ilTemplate("tpl.simple_questions.html", true, true, ilInteractiveVideoPlugin::getInstance()->getDirectory());
		if($question_id > 0)
		{
			$question->setVariable('JSON', $ajax_object->getAnswersForQuestionId($question_id));
			$question->setVariable('QUESTION_TYPE', $simple_choice->getTypeByQuestionId($question_id));
		}
		else
		{
			$question->setVariable('JSON', json_encode([]));
			$question->setVariable('QUESTION_TYPE', 0);
		}

		return $question->get();
	}

    /**
     * @throws ilWACException
     */
    public function showResults(): void
	{
        $this->setResultsSubTabs('showResults');

        $has_write = $this->access->checkAccess("write", "", $this->object->getRefId());
        $tbl = new SimpleChoiceQuestionsTableGUI($this->obj_id, 'showResults', $has_write);

		$tbl->renderTable();
	}

    /**
     * @throws ilException
     * @throws ilCtrlException
     */
    public function showQuestionsResults(): void
    {
        /**
         * @var $tpl    ilTemplate
         */
        global $tpl;

        $this->setResultsSubTabs('showQuestionsResults');
        $has_write = $this->access->checkAccess("write", "", $this->object->getRefId());
        $tbl = new SimpleChoiceQuestionsOverviewTableGUI($this->parent_obj_id, $this->parent_obj_type, $has_write);
        $tbl->renderTable();
    }

	public function showMyResults(): void
	{
        $this->setResultsSubTabs('showMyResults');
		$tbl = new SimpleChoiceQuestionsUserTableGUI($this->parent_obj_id, $this->parent_obj_type);
		$tbl->renderTable();
	}

    private function setResultsSubTabs($activate_subTab) {
        /**
         * @var $tpl    ilTemplate
         * @var $ilTabs ilTabsGUI
         */
        global $ilTabs, $ilAccess;
        $plugin = ilInteractiveVideoPlugin::getInstance();

        $ilTabs->addSubTab('showMyResults', $plugin->txt('show_my_results'),
            $this->ctrl->getLinkTarget($this, 'showMyResults'));

        if ($ilAccess->checkAccess('write', '', $this->object->getRefId())) {
            $ilTabs->addSubTab('showResults', $plugin->txt('user_results'),
                $this->ctrl->getLinkTarget($this, 'showResults'));
            $ilTabs->addSubTab('showQuestionsResults', $plugin->txt('question_results'),
                $this->ctrl->getLinkTarget($this, 'showQuestionsResults'));
            //Todo: remove tables
          #  $ilTabs->addSubTab('showCompleteOverviewOverAllResults', $plugin->txt('complete_question_results'),
          #      $this->ctrl->getLinkTarget($this, 'showCompleteOverviewOverAllResults'));
        }

        $ilTabs->activateTab('results');
        $ilTabs->activateSubTab($activate_subTab);
    }

    /**
     * @throws ilWACException
     */
    public function showCompleteOverviewOverAllResults(): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl, $ilTabs;

		$this->setSubTabs('editComments');

		$ilTabs->activateTab('editComments');
		$ilTabs->activateSubTab('showCompleteOverviewOverAllResults');
		$simple = new SimpleChoiceQuestionStatistics();
		$data = $simple->getScoreForAllQuestionsAndAllUser($this->obj_id);
		$tbl = new SimpleChoiceQuestionsCompleteUserTableGUI($this, 'showCompleteResults', $data['question']);
		$tbl_data = $data['users'];
		$tbl->setData($tbl_data);
		$tpl->setContent($tbl->getHTML());

	}

    /**
     * @throws ilCtrlException
     */
    public function confirmDeleteUserResults(): void
	{
		/**
		 * @var $tpl    ilTemplate
		 * @var $ilTabs ilTabsGUI
		 */
		global $tpl;

        $user_ids = $this->getMultiActionIdsFromUrl();

		if(!count($user_ids))
		{
            $this->tpl->setOnScreenMessage("failure", $this->lng->txt('select_one'));
			$this->showResults();
			return;
		}
		$confirm = new ilConfirmationGUI();
		$confirm->setFormAction($this->ctrl->getFormAction($this, 'deleteUserResults'));
		$confirm->setHeaderText(ilInteractiveVideoPlugin::getInstance()->txt('sure_delete_results'));
		$confirm->setConfirm($this->lng->txt('confirm'), 'deleteUserResults');
		$confirm->setCancel($this->lng->txt('cancel'), 'showResults');

        if($user_ids === [self::ACTION_ALL_TOKEN]){
            $simple = new SimpleChoiceQuestion();
            $user_ids = $simple->getUsersWithAnsweredQuestion($this->obj_id);
        }

        foreach($user_ids as $user_id)
        {
            $login = ilObjUser::_lookupName($user_id);
            $confirm->addItem('user_id[]', $user_id, $login['firstname'].' '.$login['lastname']);
        }

		$tpl->setContent($confirm->getHTML());
	}

    /**
     * @return list<string>
     */
    public function getMultiActionIdsFromUrl(): array
    {
        $ids = [];
        $query = $this->http->wrapper()->query();
        if ($query->has(self::ACTION_PARAMETER_TOKEN)) {
            $ids = $query->retrieve(
                self::ACTION_PARAMETER_TOKEN,
                $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->string())
            );
        }

        return $ids;
    }

	public function deleteUserResults(): void
	{
        $post = $this->http->wrapper()->post();
        $user_ids = [];
        if($post->has('user_id')) {
            $user_ids = $post->retrieve('user_id', $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->int()));
        }
		if(!count($user_ids))
		{
            $this->tpl->setOnScreenMessage("failure", $this->lng->txt('select_one'));
			$this->showResults();
			return;
		}


		if(is_array($user_ids) && (count($user_ids) > 0))
		{
			$simple = new SimpleChoiceQuestion();
			$simple->deleteUserResults($user_ids, $this->obj_id);
			$this->object->refreshLearningProgress();
            $this->tpl->setOnScreenMessage("success", ilInteractiveVideoPlugin::getInstance()->txt('results_successfully_deleted'));
		}
		else
		{
            $this->tpl->setOnScreenMessage("failure", ilInteractiveVideoPlugin::getInstance()->txt('invalid_user_ids'));
		}
		$this->showResults();
	}

    /**
     * @throws ilCtrlException
     */
    public function confirmDeleteQuestionsResults(): void
	{
		/**
		 * @var $tpl    ilTemplate
		 */
		global $tpl;

        $question_ids = $this->getMultiActionIdsFromUrl();

        if($question_ids === [self::ACTION_ALL_TOKEN]){
            $simple = new SimpleChoiceQuestion();
            $question_ids = $simple->getInteractiveQuestionIdsByObjId($this->obj_id);
        }

		if(!count($question_ids))
		{
            $this->tpl->setOnScreenMessage("failure", $this->lng->txt('select_one'));
			$this->showQuestionsResults();
			return;
		}
		$confirm = new ilConfirmationGUI();
		$confirm->setFormAction($this->ctrl->getFormAction($this, 'deleteQuestionsResults'));
		$confirm->setHeaderText(ilInteractiveVideoPlugin::getInstance()->txt('sure_delete_results'));
		$confirm->setConfirm($this->lng->txt('confirm'), 'deleteQuestionsResults');
		$confirm->setCancel($this->lng->txt('cancel'), 'showQuestionsResults');

		foreach($question_ids as $question_id)
		{
		    $title = ilObjComment::getCommentTitleByQuestionId($question_id);
			$confirm->addItem('question_id[]', $question_id, $title);
		}

		$tpl->setContent($confirm->getHTML());
	}

    /**
     * @throws ilCtrlException
     */
    public function editMyCommentsWrapper(): void
    {
        $comment_id = null;
        $get_param = 'tid_comment_id';
        $query = $this->http->wrapper()->query();
        if ($query->has($get_param)) {
            $comments_id = $query->retrieve(
                $get_param,
                $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->string())
            );
            $comment_id = array_shift($comments_id);
        }
        if($comment_id !== null) {
            $this->ctrl->setParameter($this, 'comment_id', $comment_id);
            $comment = new ilObjComment($comment_id);
            $target = 'editMyComment';
            if($comment->isInteractive() == 1) {
                $target = 'editQuestion';
            } else if($comment->getIsTableOfContent() === 1) {
                $target = 'editChapter';
            }
            $link_target =  $this->ctrl->getLinkTarget($this, $target);

            ilUtil::redirect($link_target);
        }
    }

    public function editCommentWrapper(): void
    {
        $comment_id = null;
        $get_param = 'tid_comment_id';
        $query = $this->http->wrapper()->query();
        if ($query->has($get_param)) {
            $comments_id = $query->retrieve(
                $get_param,
                $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->string())
            );
            $comment_id = array_shift($comments_id);
        }
        if($comment_id !== null) {
            $this->ctrl->setParameter($this, 'comment_id', $comment_id);
            $comment = new ilObjComment($comment_id);
            $target = 'editComment';
            if($comment->isInteractive() == 1) {
                $target = 'editQuestion';
            } else if($comment->getIsTableOfContent() === 1) {
                $target = 'editChapter';
            }
            $link_target =  $this->ctrl->getLinkTarget($this, $target);

            ilUtil::redirect($link_target);
        }
    }

    /**
     *
     */
	public function deleteQuestionsResults(): void
	{
        $post = $this->http->wrapper()->post();
        $question_ids = [];
        if($post->has('question_id')) {
            $question_ids = $post->retrieve('question_id', $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->int()));
        }
		if(!count($question_ids))
		{
            $this->tpl->setOnScreenMessage("failure", $this->lng->txt('select_one'));
			$this->showQuestionsResults();
			return;
		}

		if((count($question_ids) > 0))
		{
			$simple = new SimpleChoiceQuestion();
			$simple->deleteQuestionsResults($question_ids);
			$this->object->refreshLearningProgress();
            $this->tpl->setOnScreenMessage("success", ilInteractiveVideoPlugin::getInstance()->txt('results_successfully_deleted'));
		}
		else
		{
            $this->tpl->setOnScreenMessage("failure", ilInteractiveVideoPlugin::getInstance()->txt('invalid_question_ids'));
		}
		$this->showQuestionsResults();
	}
#endregion

#region AJAX
    /**
     * @throws ilTemplateException
     */
    public function getQuestionPerAjax(): void
	{
        $get = $this->http->wrapper()->query();
		$ajax_object = new SimpleChoiceQuestionAjaxHandler();

        if($get->has('comment_id')){
            $comment_id = $get->retrieve('comment_id', $this->refinery->kindlyTo()->int());
        } else {
            $this->callExit();
        }

		$existUserAnswer = SimpleChoiceQuestion::existUserAnswer($comment_id);

		$is_repeat_question = SimpleChoiceQuestion::isRepeatQuestionEnabled($comment_id);
		$tpl_json      = ilInteractiveVideoPlugin::getInstance()->getTemplate('default/tpl.show_question.html', false, false);
		if(($is_repeat_question == true)
			|| ($is_repeat_question == false && $existUserAnswer == false))
		{
			$tpl_json->setVariable('JSON', $ajax_object->getJsonForCommentId($comment_id));
			$tpl_json->show("DEFAULT", false, true);
			$this->callExit();
		}
    }

    /**
     *
     */
	public function postAnswerPerAjax(): void
	{
        $post = $this->http->wrapper()->post();

		if( $post->has('qid'))
		{
            $qid = $post->retrieve('qid', $this->refinery->kindlyTo()->int());
            if(!SimpleChoiceQuestion::isLimitAttemptsEnabled($qid)){
                $answer = [];
                if($post->has('answer')) {
                        $answer = $post->retrieve('answer', $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->string()));
                }
                $simple_choice = new SimpleChoiceQuestion();
                $simple_choice->saveAnswer($qid, $answer);

            }
            if(SimpleChoiceQuestion::existUserAnswerForQuestionId((int)$qid) === false)
            {
                $answer = [];
                if($post->has('answer')) {
                    $answer = $post->retrieve('answer', $this->refinery->kindlyTo()->listOf($this->refinery->kindlyTo()->string()));
                }
                $simple_choice = new SimpleChoiceQuestion();
                $simple_choice->saveAnswer($qid, $answer);

            }
		}

		$this->object->refreshLearningProgress([$this->user->getId()]);

		$this->showFeedbackPerAjax();
		$this->callExit();
	}

    /**
     * @throws ilTemplateException
     * @throws ilTemplateException
     * @throws ilWACException
     */
    public function generateThumbnailsFromSourcePerAjax(): void
	{
		$tpl_json = ilInteractiveVideoPlugin::getInstance()->getTemplate('default/tpl.show_question.html', false, false);
        $post = $this->http->wrapper()->post();

		if($post->has('time'))
		{
			$time = $post->retrieve('time', $this->refinery->kindlyTo()->string());
		}
		else
		{
			$time = '00:00:00.0';
		}

        $time = ilInteractiveVideoTimePicker::getSecondsFromString($time);
		$path = CLIENT_WEB_DIR . '/xvid/xvid_'.$this->object->getId().'/images';
        ilFileUtils::makeDirParents($path);
		$factory = new ilInteractiveVideoSourceFactory();
		$source = $factory->getVideoSourceObject($this->object->getSourceId());
		if($source->isFileBased())
		{
			$file_path = $source->getPath($this->object->getId());
			try{
				$json = ilInteractiveVideoFFmpeg::extractImageWrapper($file_path, '', $path , $time, true);
				$tpl_json->setVariable('JSON', $json);
				$tpl_json->show("DEFAULT", false, true);
			}catch(ilFFmpegException $e)
			{
				$tpl_json->setVariable('JSON', json_encode(['error' => $e->getMessage()]));
				$tpl_json->show("DEFAULT", false, true);
			}


		}
		$this->callExit();
	}

    /**
     * @throws ilObjectNotFoundException
     * @throws ilDatabaseException
     * @throws ilSystemStyleException
     * @throws ilTemplateException
     */
    public function showFeedbackPerAjax(): void
	{
		$tpl_json = ilInteractiveVideoPlugin::getInstance()->getTemplate('default/tpl.show_question.html', false, false);
		$ajax_object   = new SimpleChoiceQuestionAjaxHandler();
        $post = $this->http->wrapper()->post();
        $qid = null;
        if($post->has('qid'))
        {
            $qid = $post->retrieve('qid', $this->refinery->kindlyTo()->int());
        }
		$feedback      = $ajax_object->getFeedbackForQuestion($qid);
		$tpl_json->setVariable('JSON', $feedback);
		$tpl_json->show("DEFAULT");
	}

	public function postVideoStartedPerAjax(): void
	{
		global $DIC;

		$this->object->trackReadEvent();
		$this->object->saveVideoStarted($this->obj_id, $DIC->user()->getId());
        $this->object->updateLearningProgressForActor();

		$this->callExit();
	}

	public function postVideoFinishedPerAjax(): void
	{
		global $ilUser;

        $this->object->saveVideoFinished($this->obj_id, $ilUser->getId());
        $this->object->updateLearningProgressForActor();

		$this->callExit();
	}

	protected function callExit(): void
	{
		exit();
	}
#endregion

#region EXPORT
    /**
     * @throws ilWACException
     */
    public function completeCsvExport(): void
	{

		global $lng;
		$plugin = ilInteractiveVideoPlugin::getInstance();

		$simple = new SimpleChoiceQuestionStatistics();
		$data = $simple->getScoreForAllQuestionsAndAllUserOrg($this->obj_id);

		$csv = [];
		$separator = ";";

		$head_row = [];
		array_push($head_row, $lng->txt('name'));
		foreach ($data['question'] as $key => $row)
		{
			array_push($head_row, trim($row['title'], '"'));
			array_push($head_row, trim($row['title'], '"') . ' ' .$plugin->txt('answers') );
		}
		array_push($head_row, $plugin->txt('answered') );
		array_push($head_row, $plugin->txt('sum'));
		array_push($csv, ilCSVUtil::processCSVRow($head_row, TRUE, $separator) );
		$ignore_colum = ['name', 'answerd', 'sum'];
		foreach ($data['users'] as $key => $row)
		{
			$csvrow = [];
			foreach ( $row as $type => $value)
			{
				array_push($csvrow, trim($value, '"'));
				if(isset($data['answers'][$key][$type]))
				{
					array_push($csvrow, trim($data['answers'][$key][$type], '"'));
				}
				else if(!in_array($type, $ignore_colum))
				{
					array_push($csvrow, '');
				}
			}
			array_push($csv, ilCSVUtil::processCSVRow($csvrow, TRUE, $separator));
		}
		$csvoutput = "";
		foreach ($csv as $row)
		{
			$csvoutput .= join($separator, $row) . "\n";
		}
		ilUtil::deliverData($csvoutput, $this->object->getTitle() .  ".csv");
	}

    /**
     *
     */
	public function exportMyComments(): void
	{
		global $lng;
		$plugin = ilInteractiveVideoPlugin::getInstance();

		$data = $this->object->getCommentsTableDataByUserId();

		$csv = [];
		$separator = ";";

		$head_row = [];
		array_push($head_row, $lng->txt('id'));
		array_push($head_row, $lng->txt('time'));
		array_push($head_row, $plugin->txt('time_end') );
		array_push($head_row, $plugin->txt('comment_title'));
		array_push($head_row, $plugin->txt('comment'));
		array_push($head_row, $plugin->txt('is_table_of_content'));
        array_push($head_row, $plugin->txt('visibility'));
		array_push($head_row, $plugin->txt('reply_to'));

		array_push($csv, ilCSVUtil::processCSVRow($head_row, TRUE, $separator) );
		foreach ($data as $key => $row)
		{
			$csvrow = [];
			foreach ( $row as $type => $value)
			{
				array_push($csvrow, trim($value, '"'));
			}
			array_push($csv, ilCSVUtil::processCSVRow($csvrow, TRUE, $separator));
		}
		$csvoutput = "";
		foreach ($csv as $row)
		{
			$csvoutput .= join($separator, $row) . "\n";
		}
		ilUtil::deliverData($csvoutput, $this->object->getTitle() .  ".csv");
	}

    /**
     *
     */
	public function exportAllComments(): void
	{
		global $lng;
		$plugin = ilInteractiveVideoPlugin::getInstance();

		$data = $this->object->getCommentsTableData(true, false, false, true);

		$csv = [];
		$separator = ";";

		$head_row = [];

		array_push($head_row, $lng->txt('id'));
		array_push($head_row, $lng->txt('time'));
		array_push($head_row, $plugin->txt('time_end') );
		array_push($head_row, $plugin->txt('user') );
		array_push($head_row, $this->lng->txt('login') );
		array_push($head_row, $this->lng->txt('firstname') );
		array_push($head_row, $this->lng->txt('lastname') );
		array_push($head_row, $this->lng->txt('email') );
		array_push($head_row, $plugin->txt('comment_title'));
		array_push($head_row, $plugin->txt('comment'));
		array_push($head_row, $plugin->txt('tutor'));
        array_push($head_row, $plugin->txt('interactive'));
		//array_push($head_row, $plugin->txt('compulsory'));
		array_push($head_row, $plugin->txt('type'));
		array_push($head_row, 'marker');
		array_push($head_row, $plugin->txt('reply_to'));
		//array_push($head_row, $plugin->txt('toc'));

		array_push($csv, ilCSVUtil::processCSVRow($head_row, TRUE, $separator) );

		foreach ($data as $key => $row)
		{
			$csvrow = [];
			foreach ( $row as $type => $value)
			{
                if(! in_array($type, ['user_name_presentation'])) {
                    array_push($csvrow, trim($value, '"'));
                }
			}
			array_push($csv, ilCSVUtil::processCSVRow($csvrow, TRUE, $separator));
		}
		$csvoutput = "";
		foreach ($csv as $row)
		{
			$csvoutput .= join($separator, $row) . "\n";
		}
		ilUtil::deliverData($csvoutput, $this->object->getTitle() .  ".csv");
	}
#endregion

    /**
     * @throws ilCtrlException
     */
    public static function _goto(array $a_target): void
	{
		/**
		 * @var $ilCtrl ilCtrl
		 * @var $ilAccess ilAccessHandler
		 */
		global $ilCtrl, $ilAccess, $lng, $DIC;

		$t			= explode("_", $a_target[0]);
		$ref_id		= (int) $t[0];
		$class_name	= $a_target[1];
        $get = $DIC->http()->wrapper()->query();

		if ($ilAccess->checkAccess("read", "", $ref_id))
		{
			$ilCtrl->setTargetScript("ilias.php");
			$ilCtrl->setParameterByClass($class_name, "ref_id", $ref_id);
			$ilCtrl->saveParameterByClass($class_name, 'xvid_referrer_ref_id');
            $xvid_referrer = '';
            if($get->has('xvid_referrer')){
                $xvid_referrer = $get->retrieve('xvid_referrer', $DIC->refinery()->kindlyTo()->string());
            }
			$ilCtrl->setParameterByClass($class_name, 'xvid_referrer', urlencode($xvid_referrer));
			$ilCtrl->redirectByClass(["ilobjplugindispatchgui", $class_name], "");
		}
		else if($ilAccess->checkAccess("visible", "", $ref_id))
		{
			$ilCtrl->setTargetScript("ilias.php");
			$ilCtrl->setParameterByClass($class_name, "ref_id", $ref_id);
			$ilCtrl->saveParameterByClass($class_name, 'xvid_referrer_ref_id');
            if($get->has('xvid_referrer')){
                $xvid_referrer = $get->retrieve('xvid_referrer', $DIC->refinery()->kindlyTo()->string());
            }
			$ilCtrl->setParameterByClass($class_name, 'xvid_referrer', urlencode($xvid_referrer));
			$ilCtrl->redirectByClass(["ilobjplugindispatchgui", $class_name], "infoScreen");
		}
		else if ($ilAccess->checkAccess("read", "", ROOT_FOLDER_ID))
		{
            $DIC->ui()->mainTemplate()->setOnScreenMessage("failure", sprintf($lng->txt("msg_no_perm_read_item"),
                ilObject::_lookupTitle(ilObject::_lookupObjId($ref_id))));
            ilObjectGUI::_gotoRepositoryRoot();
		}
	}
    protected function afterSave(ilObject $new_object): void
    {
        global $DIC;
        $post = $DIC->http()->wrapper()->post();
        if($post->has('source_id')) {
            $source_id = $post->retrieve('source_id', $DIC->refinery()->kindlyTo()->string());
            if($source_id === 'opc') {
                $DIC->ctrl()->setParameter($this, 'ref_id', $new_object->getRefId());
                $DIC->ctrl()->setParameter(new ilObjInteractiveVideoGUI(), 'xvid_plugin_ctrl', 'ilInteractiveVideoOpenCastGUI');
                $DIC->ctrl()->setParameter(new ilObjInteractiveVideoGUI(), 'xvid_source_id', $source_id);
                $DIC->ctrl()->redirectByClass(['ilobjplugindispatchgui', 'ilObjInteractiveVideoGUI'], 'update');
            }
        }
        parent::afterSave($new_object);
    }

}
