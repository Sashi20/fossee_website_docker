<?php /**
 * @file
 * Contains \Drupal\fellowship_testimonials\Controller\DefaultController.
 */

namespace Drupal\fellowship_testimonials\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;



/**
 * Default controller for the fellowship_testimonials module.
 */
class DefaultController extends ControllerBase {

  public function fellowship_testimonials_display_year_wise() {
    $page_content = "";
    /*$query = "
            SELECT * FROM fellowship_testimonials
            ORDER BY id DESC
        ";
        $result = pager_query($query, 4, 0, "SELECT COUNT(*) FROM fellowship_testimonials");*/
    $query = \Drupal::database()->select('fellowship_testimonials');
    $query->fields('fellowship_testimonials');
    $query->orderBy('year', $year);
    $result = $query->extend('PagerDefault')->limit(3)->execute();

    $page_content .= "<div id='fellowship_testimonials-wrapper'>";
    while ($row = $result->fetchObject()) {
      $speakerquery = \Drupal::database()->select('fellows');
      $speakerquery->fields('fellows');
      $speakerquery->condition('t_id', $row->id);
      $speakerresult = $speakerquery->execute();

      $page_content .= "
              <div class='container-testimonial'>
 <video title='' controls='' preload='' data-setup='{}' width='500' height='400'>
 <source src={$row->testimonial_video} type='video/mp4'>
                                </video> ";
      while ($speakerrow = $speakerresult->fetchObject()) {
        $page_content .= "<p><span>{$speakerrow->name}</span><br>Institute: {$speakerrow->institute}, {$speakerrow->place}<br><br><span style='margin-right:0;'>";
      }
      $page_content .= "Fellowship task</span>: {$row->fellowship_task}
            <br><br><span>Fellowship Year</span>: {$row->year}</p></div>";

    }
    $page_content .= "</div> <!-- /#fellowship_testimonials-wrapper -->";
    //$page_content .= theme("pager", NULL, 4, 0);
    // @FIXME
    // theme() has been renamed to _theme() and should NEVER be called directly.
    // Calling _theme() directly can alter the expected output and potentially
    // introduce security issues (see https://www.drupal.org/node/2195739). You
    // should use renderable arrays instead.
    // 
    // 
    // @see https://www.drupal.org/node/2195739
    // $page_content .= theme('pager', array('header' => NULL, 'rows' => 4 ));

    return $page_content;
  }

  public function fellowship_testimonials_add_all() {
    $page_content = "";
    $fellowship_testimonials_add_form = \Drupal::formBuilder()->getForm("fellowship_testimonials_add_form");
    $page_content .= \Drupal::service("renderer")->render($fellowship_testimonials_add_form);
    return $page_content;
  }

  public function fellowship_testimonials_admin_view_all() {

    $page_content = "";
    //var_dump($testimonial_id);die;
    // if ($testimonial_id) {

    //   $fellowship_testimonials_edit_form = \Drupal::formBuilder()->getForm("fellowship_testimonials_edit_form", $testimonial_id);
    //   $page_content .= \Drupal::service("renderer")->render($fellowship_testimonials_edit_form);
    // }
    //else {
      $query = \Drupal::database()->select('fellowship_testimonials');
      $query->fields('fellowship_testimonials');
      $query->orderBy('id', 'DESC');
      //$query->condition('id', $speakerrow->t_id);
      $result = $query->execute();

      $headers = [
        "Name",
        "Institute",
        "Activity Name",
        "Type",
        "Action",
        "Status",
      ];

      $rows = [];
      while ($row = $result->fetchObject()) {
        $speakerquery = \Drupal::database()->query("SELECT GROUP_CONCAT(name separator ', ') as name, GROUP_CONCAT(institute separator ', ') as institute FROM fellows WHERE t_id = :t_id GROUP BY t_id", [
          ":t_id" => $row->id
          ]);
        if ($row->testimonial_type == 'T') {
          $testimonial_type = "Text";
        }
        else {
          $testimonial_type = "Video";
        }
        if ($row->hidden == 1) {
          $display_status = "Hidden to public";
        }
        else {
          $display_status = "Displayed to public";
        }
        /*$speakerquery = db_select('fellows');
            $speakerquery->fields('fellows');
            $speakerquery->condition('t_id', $row->id);
            $speakerresult = $speakerquery->execute();*/
        while ($speakerrow = $speakerquery->fetchObject()) {
          $fellow_name = $speakerrow->name;
          $institute = $speakerrow->institute;
        }
        //$speakerrow = $speakerresult->fetchObject();
        // @FIXME
        // l() expects a Url object, created from a route name or external URI.
        $item = array(
                            $fellow_name,
                            $institute,
                            $row -> activity,
                            $testimonial_type,
                            $link = Link::fromTextAndUrl(t('Edit'),Url::fromUri("internal:/internship-experiences/edit/{$row->id}"))->toString(),
                           // l("Delete", "fellowship-testimonials/delete/{$row->id}")
                            $display_status
        
                        );

        array_push($rows, $item);
        //}
      //}
      //$page_content .= theme("table", $headers, $rows);
      // @FIXME
      // theme() has been renamed to _theme() and should NEVER be called directly.
      // Calling _theme() directly can alter the expected output and potentially
      // introduce security issues (see https://www.drupal.org/node/2195739). You
      // should use renderable arrays instead.
      // 
      // 
      // @see https://www.drupal.org/node/2195739
      // $page_content .= theme('table', array('header' => $headers, 'rows' => $rows ));
      $page_content = [
    '#theme' => 'table',
    '#header' => $headers,
    '#rows' => $rows,
  ];

    }
    return $page_content;
  }

  public function animation_hackathon_vle_registration() {
    $page_content = "";
    $animation_hackathon_vle_registration_form = \Drupal::formBuilder()->getForm("animation_hackathon_vle_registration_form");
    $page_content .= \Drupal::service("renderer")->render($animation_hackathon_vle_registration_form);
    return $page_content;
  }

  public function view_animation_hackathon_vle_registrations() {
    $page_content = "";

    $query = \Drupal::database()->select('animation_hackathon_vle_registration');
    $query->fields('animation_hackathon_vle_registration');
    $result = $query->execute();
    $page_content .= "Total number of registrations: " . $result->rowCount() . "<br>Click <a href='registrations/download'>here</a> to download the CSV with participant details";
    return $page_content;
  }

  public function download_registration_details() {
    $user = \Drupal::currentUser();
    /* get pending submissions to be approved */

    $root_path = vle_registration_csv_path();
    $my_submission_rows = [];
    $query = \Drupal::database()->select('animation_hackathon_vle_registration');
    $query->fields('animation_hackathon_vle_registration');
    $all_submissions_q = $query->execute();
    $participants_email_id_file = $root_path . "participants.csv";
    $fp = fopen($participants_email_id_file, "w");
    /* making the first row */
    $item = [
      "Country",
      "State",
      "District",
      "Block",
      "CSC ID",
      "Team size",
      "Team member 1 Name",
      "Team member 1 Email",
      "Team member 1 Contact",
      "Team member 1 Gender",
      "Team member 1 Category",
      "Team member 1 Institution",
      "Team member 2 Name",
      "Team member 2 Email",
      "Team member 2 Contact",
      "Team member 2 Gender",
      "Team member 2 Category",
      "Team member 2 Institution",
      "Know Synfig",
      "Other Softwares used",
      "How did you come to know about the event?",
      "About team",
      "Date of registration",
    ];
    fputcsv($fp, $item);

    while ($row = $all_submissions_q->fetchObject()) {
      $item = [
        $row->country,
        $row->state,
        $row->district,
        $row->block_name,
        $row->csc_id,
        $row->team_size,
        $row->team_member_1_name,
        $row->team_member_1_email,
        $row->team_member_1_contact,
        $row->team_member_1_gender,
        $row->team_member_1_category,
        $row->team_member_1_institution,
        $row->team_member_2_name,
        $row->team_member_2_email,
        $row->team_member_2_contact,
        $row->team_member_2_gender,
        $row->team_member_2_category,
        $row->team_member_2_institution,
        $row->know_synfig,
        $row->other_softwares_used,
        $row->information_about_event,
        $row->about_team,
        date("d-m-Y", $row->registration_timestamp),
      ];
      fputcsv($fp, $item);
    }
    fclose($fp);
    if ($participants_email_id_file) {
      ob_clean();
      header("Pragma: public");
      header("Expires: 0");
      header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
      header("Cache-Control: public");
      header("Content-Description: File Transfer");
      header('Content-Type: application/csv');
      header('Content-disposition: attachment; filename=participant-details.csv');
      header('Content-Length:' . filesize($participants_email_id_file));
      header("Content-Transfer-Encoding: binary");
      header('Expires: 0');
      header('Pragma: no-cache');
      readfile($participants_email_id_file);
      /*ob_end_flush();
            ob_clean();
            flush();*/
    }
  }

}
