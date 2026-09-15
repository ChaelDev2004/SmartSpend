<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $data = $this->data;

        return [
            'id' => $this->id,
            'type' => $this->type,
            'type_label' => $this->getNotificationTypeLabel(),
            'read_at' => $this->read_at ? $this->read_at->toISOString() : null,
            'is_read' => !is_null($this->read_at),
            'created_at' => $this->created_at ? $this->created_at->toISOString() : null,
            'created_at_formatted' => $this->created_at ? $this->created_at->format('M d, Y') : null,
            'created_at_diff' => $this->created_at ? $this->created_at->diffForHumans() : null,

            // Notification content
            'title' => $data['title'] ?? $this->getDefaultTitle(),
            'message' => $data['message'] ?? $this->getDefaultMessage(),
            'icon' => $data['icon'] ?? $this->getDefaultIcon(),
            'color' => $data['color'] ?? 'info',

            // Action links
            'link' => $data['link'] ?? null,
            'action_url' => $data['action_url'] ?? $data['link'] ?? null,

            // Additional data based on notification type
            'data' => $this->getAdditionalData($data),
        ];
    }

    /**
     * Get notification type label
     */
    private function getNotificationTypeLabel()
    {
        $types = [
            'event_registration' => 'Event Registration',
            'event_registration_notification' => 'New Event Registration',
            'ad_saved' => 'Ad Saved',
            'ad_removed' => 'Ad Removed',
            'ad_contact' => 'Ad Contact',
            'franchise_application_submitted' => 'Application Submitted',
            'franchise_application_updated' => 'Application Updated',
            'application_cancelled' => 'Application Cancelled',
            'profile_updated' => 'Profile Updated',
            'report_submitted' => 'Report Submitted',
            'new_event_registration' => 'New Registration',
            'new_franchise_application' => 'New Application',
            'ad_reported' => 'Ad Reported',
            'system_notification' => 'System Notification',
        ];

        return $types[$this->type] ?? 'Notification';
    }

    /**
     * Get default title based on notification type
     */
    private function getDefaultTitle()
    {
        $titles = [
            'event_registration' => 'Event Registration',
            'event_registration_notification' => 'New Registration',
            'ad_saved' => 'Ad Saved',
            'ad_removed' => 'Ad Removed',
            'ad_contact' => 'New Inquiry',
            'franchise_application_submitted' => 'Application Submitted',
            'franchise_application_updated' => 'Application Updated',
            'application_cancelled' => 'Application Cancelled',
            'profile_updated' => 'Profile Updated',
            'report_submitted' => 'Report Received',
        ];

        return $titles[$this->type] ?? 'Notification';
    }

    /**
     * Get default message based on notification type
     */
    private function getDefaultMessage()
    {
        $messages = [
            'event_registration' => 'You have successfully registered for an event.',
            'event_registration_notification' => 'Someone registered for your event.',
            'ad_saved' => 'Ad has been saved to your collection.',
            'ad_removed' => 'Ad has been removed from your saved items.',
            'ad_contact' => 'Someone is interested in your ad.',
            'franchise_application_submitted' => 'Your application has been submitted.',
            'profile_updated' => 'Your profile was updated successfully.',
        ];

        return $messages[$this->type] ?? 'You have a new notification.';
    }

    /**
     * Get default icon based on notification type
     */
    private function getDefaultIcon()
    {
        $icons = [
            'event_registration' => 'calendar-check',
            'event_registration_notification' => 'user-plus',
            'ad_saved' => 'bookmark-check',
            'ad_removed' => 'bookmark-slash',
            'ad_contact' => 'envelope',
            'franchise_application_submitted' => 'send',
            'profile_updated' => 'check-circle',
            'report_submitted' => 'flag',
        ];

        return $icons[$this->type] ?? 'bell';
    }

    /**
     * Get additional data based on notification type
     */
    private function getAdditionalData($data)
    {
        $additional = [];

        switch ($this->type) {
            case 'event_registration':
            case 'event_registration_notification':
                $additional = [
                    'event_id' => $data['event_id'] ?? null,
                    'event_title' => $data['event_title'] ?? null,
                    'event_date' => $data['event_date'] ?? null,
                    'event_time' => $data['event_time'] ?? null,
                    'event_location' => $data['event_location'] ?? null,
                    'registered_at' => $data['registered_at'] ?? null,
                ];
                break;

            case 'ad_saved':
            case 'ad_removed':
            case 'ad_contact':
                $additional = [
                    'content_id' => $data['content_id'] ?? null,
                    'content_title' => $data['content_title'] ?? null,
                ];

                if ($this->type === 'ad_contact') {
                    $additional['contact_message'] = $data['contact_message'] ?? null;
                    $additional['contact_name'] = $data['contact_name'] ?? null;
                    $additional['contact_email'] = $data['contact_email'] ?? null;
                    $additional['contact_phone'] = $data['contact_phone'] ?? null;
                }
                break;

            case 'franchise_application_submitted':
            case 'franchise_application_updated':
                $additional = [
                    'application_id' => $data['application_id'] ?? null,
                    'business_name' => $data['business_name'] ?? null,
                    'submitted_at' => $data['submitted_at'] ?? null,
                    'status' => $data['status'] ?? null,
                ];
                break;

            case 'report_submitted':
                $additional = [
                    'content_id' => $data['content_id'] ?? null,
                    'content_title' => $data['content_title'] ?? null,
                    'reason' => $data['reason'] ?? null,
                ];
                break;

            case 'profile_updated':
                $additional = [
                    'updated_fields' => $data['updated_fields'] ?? [],
                ];
                break;

            default:
                $additional = $data;
                break;
        }

        // Remove data that's already in the main response to avoid duplication
        unset($additional['title'], $additional['message'], $additional['icon'], $additional['color'], $additional['link']);

        return $additional;
    }

    /**
     * Get additional data that should be returned with the resource array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function with($request)
    {
        return [
            'success' => true,
        ];
    }
}
