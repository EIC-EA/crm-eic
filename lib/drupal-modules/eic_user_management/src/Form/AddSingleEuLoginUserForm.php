<?php

declare(strict_types=1);

namespace Drupal\eic_user_management\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\cas\Exception\CasLoginException;
use Drupal\cas\Service\CasUserManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\user\RoleInterface;
use Drupal\user\UserInterface;

/**
 * Pre-registers a single EU Login user with an explicit email address.
 */
class AddSingleEuLoginUserForm extends FormBase {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected CasUserManager $casUserManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('cas.user_manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'eic_user_management_add_single';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['intro'] = [
      '#markup' => '<p>' . $this->t('Pre-register one user so they can log in with EU Login. Use this form when the email address is not "username@domain".') . '</p>',
    ];

    $form['eulogin_username'] = [
      '#type' => 'textfield',
      '#title' => $this->t('EU Login username'),
      '#required' => TRUE,
      '#maxlength' => UserInterface::USERNAME_MAX_LENGTH,
      '#description' => $this->t('The EU Login username (e.g. n0123abc). It is also used as the Drupal username.'),
    ];

    $form['first_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('First name'),
      '#required' => TRUE,
      '#maxlength' => 64,
    ];

    $form['last_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Last name'),
      '#required' => TRUE,
      '#maxlength' => 64,
    ];

    $form['mail'] = [
      '#type' => 'email',
      '#title' => $this->t('Email address'),
      '#required' => TRUE,
      '#maxlength' => 254,
    ];

    $roles = [];
    foreach ($this->entityTypeManager->getStorage('user_role')->loadMultiple() as $id => $role) {
      if (!in_array($id, [RoleInterface::ANONYMOUS_ID, RoleInterface::AUTHENTICATED_ID], TRUE)) {
        $roles[$id] = Html::escape((string) $role->label());
      }
    }
    $form['roles'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Role(s)'),
      '#options' => $roles,
      '#access' => $this->currentUser()->hasPermission('administer permissions'),
    ];

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Create account'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $username = trim((string) $form_state->getValue('eulogin_username'));
    $mail = trim((string) $form_state->getValue('mail'));
    $form_state->setValue('eulogin_username', $username);
    $form_state->setValue('mail', $mail);

    if ($this->casUserManager->getUidForCasUsername($username)) {
      $form_state->setErrorByName('eulogin_username', $this->t('An account is already linked to the EU Login username %name.', ['%name' => $username]));
    }
    $storage = $this->entityTypeManager->getStorage('user');
    if ($storage->loadByProperties(['name' => $username])) {
      $form_state->setErrorByName('eulogin_username', $this->t('The Drupal username %name is already taken.', ['%name' => $username]));
    }
    if ($storage->loadByProperties(['mail' => $mail])) {
      $form_state->setErrorByName('mail', $this->t('The email address %mail is already used by another account.', ['%mail' => $mail]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $username = $form_state->getValue('eulogin_username');
    $roles = array_values(array_filter((array) $form_state->getValue('roles')));

    try {
      $user = $this->casUserManager->register($username, $username, [
        'mail' => $form_state->getValue('mail'),
        'roles' => $roles,
      ]);
      $this->updateCiviContactNames(
        (int) $user->id(),
        trim((string) $form_state->getValue('first_name')),
        trim((string) $form_state->getValue('last_name')),
      );
      $this->messenger()->addStatus($this->t('Created account for @link.', [
        '@link' => $user->toLink(NULL, 'edit-form')->toString(),
      ]));
      $form_state->setRedirect('entity.user.collection');
    }
    catch (CasLoginException $e) {
      $this->logger('eic_user_management')->error('Could not register EU Login user %name: %e', [
        '%name' => $username,
        '%e' => $e->getMessage(),
      ]);
      $this->messenger()->addError($this->t('The account could not be created. Check the logs for details.'));
    }
  }

  /**
   * Stores first/last name on the CiviCRM contact linked to the Drupal user.
   *
   * Drupal users have no name fields; CiviCRM creates and links a contact
   * (UFMatch) when the user is created, so the names live there.
   */
  protected function updateCiviContactNames(int $uid, string $first, string $last): void {
    try {
      \Drupal::service('civicrm')->initialize();
      $contactId = \Civi\Api4\UFMatch::get(FALSE)
        ->addSelect('contact_id')
        ->addWhere('uf_id', '=', $uid)
        ->execute()
        ->first()['contact_id'] ?? NULL;
      if (!$contactId) {
        throw new \RuntimeException('No CiviCRM contact linked to user ' . $uid);
      }
      \Civi\Api4\Contact::update(FALSE)
        ->addWhere('id', '=', $contactId)
        ->addValue('first_name', $first)
        ->addValue('last_name', $last)
        ->execute();
    }
    catch (\Throwable $e) {
      $this->logger('eic_user_management')->error('Could not set names on CiviCRM contact for user @uid: @e', [
        '@uid' => $uid,
        '@e' => $e->getMessage(),
      ]);
      $this->messenger()->addWarning($this->t('The account was created, but the first/last name could not be saved on the CiviCRM contact.'));
    }
  }

}
