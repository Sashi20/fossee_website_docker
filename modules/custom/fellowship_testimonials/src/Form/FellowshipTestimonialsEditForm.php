<?php

namespace Drupal\fellowship_testimonials\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Messenger\MessengerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Routing\RouteMatchInterface;

class FellowshipTestimonialsEditForm extends FormBase {

  protected $database;
  protected $messenger;

  public function __construct(Connection $database, MessengerInterface $messenger) {
    $this->database = $database;
    $this->messenger = $messenger;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database'),
      $container->get('messenger')
    );
  }

  public function getFormId() {
    return 'fellowship_testimonials_edit_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {
    // Load testimonial data.
    $route_match = \Drupal::routeMatch();
  $testimonial_id = (int) $route_match->getParameter('id');
    $query = $this->database->select('fellowship_testimonials', 'ft');
    $query->fields('ft');
    $query->condition('id', $testimonial_id);
    $row = $query->execute()->fetchObject();

    $form['activity'] = [
      '#type' => 'select',
      '#title' => $this->t('Select Activity'),
      '#options' => [
        'Semester Long Internship' => $this->t('Semester Long Internship'),
        'FOSSEE Summer Fellowship' => $this->t('FOSSEE Summer Fellowship'),
      ],
      '#required' => TRUE,
      '#default_value' => $row->activity,
    ];

    $form['fellowship_year'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Enter the year of participation'),
      '#attributes' => ['placeholder' => $this->t('For eg: 2019')],
      '#required' => TRUE,
      '#default_value' => $row->year,
    ];

    $form['fellowship_task'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Enter FLOSS category'),
      '#attributes' => ['placeholder' => $this->t('For eg: Python, DWSIM, eSim etc')],
      '#required' => TRUE,
      '#default_value' => $row->fellowship_task,
    ];

    $form['opt_text_or_video'] = [
      '#type' => 'select',
      '#title' => $this->t('Select type of experience'),
      '#options' => [
        'T' => $this->t('Text'),
        'V' => $this->t('Video'),
      ],
      '#required' => TRUE,
      '#default_value' => $row->testimonial_type,
      '#disabled' => TRUE,
    ];

    if ($row->testimonial_type == 'T') {
      $form['testimonial_text'] = [
        '#type' => 'text_format',
        '#format' => 'full_html',
        '#title' => $this->t('Enter the experience in text format'),
        '#default_value' => $row->testimonial_text,
        '#prefix' => '<div id="testimonial-text">',
        '#suffix' => '</div>',
      ];
    } else {
      $form['testimonial_video'] = [
        '#type' => 'textfield',
        '#title' => $this->t('URL to experience video'),
        '#attributes' => ['placeholder' => $this->t('Copy paste the static URL of the video, for eg: https://static.fossee.in/fossee/videos/FOSSEE_intern_Video/DSC_0006.m4v')],
        '#default_value' => $row->testimonial_video,
        '#prefix' => '<div id="testimonial-video">',
        '#suffix' => '</div>',
      ];
    }
//var_dump($row->id);die;
    // Load fellows data.
    $query_s = $this->database->select('fellows', 'f');
    $query_s->fields('f');
    $query_s->condition('t_id', $row->id);
    $result_s = $query_s->execute();
    $num_of_fellowresults = count($result_s->fetchAll());
    //var_dump($num_of_fellowresults);die;
    //$num_of_fellowresults = $result_s->rowCount();

    $form['fellows_fieldset'] = [
      '#type' => 'fieldset',
      '#tree' => TRUE,
      '#prefix' => '<div id="fellows-fieldset-wrapper">',
      '#suffix' => '</div>',
    ];
  $result_s = $query_s->execute();
    if ($num_of_fellowresults > 0) {
     $form_state->set('num_fellows', $num_of_fellowresults);
     // var_dump($form_state->getValue('num_fellows'));die;
     
      $temp = 0;
      $i = 0;
      while ($row_s = $result_s->fetchObject()) {
        //var_dump("hi");die;
        $temp = $i;
        $form['fellows_fieldset'][$i]['s_text'] = [
          '#type' => 'item',
          '#markup' => '<h4><label>' . $this->t('Participant : @num', ['@num' => $temp + 1]) . '</label></h4>',
        ];
        $form['fellows_fieldset'][$i]['f_id'] = [
          '#type' => 'hidden',
          '#default_value' => $row_s->f_id,
        ];
        $form['fellows_fieldset'][$i]['fellowname'] = [
          '#type' => 'textfield',
          '#title' => $this->t('Name'),
          '#default_value' => $row_s->name,
        ];
        $form['fellows_fieldset'][$i]['institute'] = [
          '#type' => 'textfield',
          '#title' => $this->t('Institute'),
          '#default_value' => $row_s->institute,
        ];
        $form['fellows_fieldset'][$i]['place'] = [
          '#type' => 'textfield',
          '#title' => $this->t('Place'),
          '#default_value' => $row_s->place,
        ];
        $i++;
      }
      $form['fellows_count'] = [
        '#type' => 'hidden',
        '#value' => $temp,
      ];
    } else {
      if (empty($form_state->get('num_fellows'))) {
        $form_state->set('num_fellows', 1);
      }
      //var_dump('hi');die;
      $temp = 0;
      for ($i = 0; $i < $form_state->get('num_fellows'); $i++) {
        $temp = $i;
        $form['fellows_fieldset'][$i]['s_text'] = [
          '#type' => 'item',
          '#markup' => '<h4><label>' . $this->t('Participant : @num', ['@num' => $temp + 1]) . '</label></h4>',
        ];
        $form['fellows_fieldset'][$i]['fellowname'] = [
          '#type' => 'textfield',
          '#title' => $this->t('Name'),
          '#default_value' => '',
        ];
        $form['fellows_fieldset'][$i]['institute'] = [
          '#type' => 'textfield',
          '#title' => $this->t('University'),
          '#default_value' => '',
        ];
        $form['fellows_fieldset'][$i]['place'] = [
          '#type' => 'textfield',
          '#title' => $this->t('Place'),
          '#default_value' => '',
        ];
        $form['fellows_count'] = [
        '#type' => 'hidden',
        '#value' => $temp,
      ];
      }
    }
      // $form['fellows_fieldset']['add_fellows'] = [
      //   '#type' => 'submit',
      //   '#value' => $this->t('Add Participant'),
      //   '#limit_validation_errors' => [],
      //   '#submit' => ['::fellowsAddMoreAddOne'],
      //   '#ajax' => [
      //     'callback' => '::fellowsAddMoreCallback',
      //     'wrapper' => 'fellows-fieldset-wrapper',
      //   ],
      // ];
      
      // //if ($form_state->get('num_fellows') > 1) {
        
      //   $form['fellows_fieldset']['remove_fellows'] = [
      //     '#type' => 'submit',
      //     '#value' => $this->t('Remove'),
      //     '#limit_validation_errors' => [],
      //     '#submit' => ['::fellowsAddMoreRemoveOne'],
      //     '#ajax' => [
      //       'callback' => '::fellowsAddMoreCallback',
      //       'wrapper' => 'fellows-fieldset-wrapper',
      //     ],
      //   ];
      //}
    //}

    $form['testimonial_id'] = [
      '#type' => 'hidden',
      '#value' => $testimonial_id,
    ];

    $form['hidden'] = [
      '#type' => 'radios',
      '#title' => $this->t('Do you want to hide the testimonial from the public?'),
      '#options' => [
        '1' => $this->t('Yes'),
        '0' => $this->t('No'),
      ],
      '#default_value' => $row->hidden,
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit'),
    ];
    

    return $form;
  }

  public function fellowsAddMoreCallback(array &$form, FormStateInterface $form_state) {
    return $form['fellows_fieldset'];
  }

  public function fellowsAddMoreAddOne(array &$form, FormStateInterface $form_state) {
    $form_state->set('num_fellows', $form_state->get('num_fellows') + 1);
    $form_state->setRebuild(TRUE);
  }

  public function fellowsAddMoreRemoveOne(array &$form, FormStateInterface $form_state) {
    if ($form_state->get('num_fellows') > 1) {
      $form_state->set('num_fellows', $form_state->get('num_fellows') - 1);
    }
    $form_state->setRebuild(TRUE);
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Add validation logic here.
    // /var_dump($form_state->get('num_fellows'));die;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $testimonial_type = $values['opt_text_or_video'];

    if ($testimonial_type === 'V') {
      $this->database->update('fellowship_testimonials')
        ->fields([
          'activity' => $values['activity'],
          'year' => $values['fellowship_year'],
          'fellowship_task' => $values['fellowship_task'],
          'testimonial_video' => $values['testimonial_video'],
          'hidden' => $values['hidden'],
        ])
        ->condition('id', $values['testimonial_id'])
        ->execute();
    } else {
      $this->database->update('fellowship_testimonials')
        ->fields([
          'activity' => $values['activity'],
          'year' => $values['fellowship_year'],
          'fellowship_task' => $values['fellowship_task'],
          'testimonial_text' => $values['testimonial_text']['value'],
          'testimonial_text_format' => $values['testimonial_text']['format'],
          'hidden' => $values['hidden'],
        ])
        ->condition('id', $values['testimonial_id'])
        ->execute();
    }

    $fellows_upload = 0;
    for ($i = 0; $i <= $values['fellows_count']; $i++) {
      if (!empty($values['fellows_fieldset'][$i]['f_id'])) {
        if (!empty($values['fellows_fieldset'][$i]['fellowname'])) {
          $this->database->update('fellows')
            ->fields([
              'name' => trim($values['fellows_fieldset'][$i]['fellowname']),
              'institute' => trim($values['fellows_fieldset'][$i]['institute']),
              'place' => trim($values['fellows_fieldset'][$i]['place']),
            ])
            ->condition('f_id', $values['fellows_fieldset'][$i]['f_id'])
            ->execute();
          $fellows_upload++;
        }
      }
    }

    if ($fellows_upload === 0) {
      $this->messenger->addError($this->t('Something went wrong, please try again.'));
    } else {
      $this->messenger->addStatus($this->t('Internship Experiences updated successfully.'));
    }

    // /$form_state->setRedirect('fellowship_testimonials.edit', ['testimonial_id' => $values['testimonial_id']]);
  }
}