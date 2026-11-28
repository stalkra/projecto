export interface User {
  id: number;
  name: string;
  email: string;
  role: string;
  role_label: string;
  title: string | null;
  avatar_color?: string;
  is_dummy?: boolean;
}

export interface Project {
  id: number;
  name: string;
  key: string;
  description: string | null;
  status: string;
  status_label: string;
  start_date: string | null;
  target_date: string | null;
  owner?: User;
  created_by?: User;
  members?: User[];
  tickets_count?: number;
  members_count?: number;
  open_tickets_count?: number;
  archived_at: string | null;
  created_at?: string;
  updated_at?: string;
}

export interface ProjectMember {
  id: number;
  role: string;
  role_label: string;
  joined_at: string | null;
  user: User;
}

export interface Sprint {
  id: number;
  project_id: number;
  name: string;
  description: string | null;
  status: string;
  status_label: string;
  start_date: string | null;
  end_date: string | null;
  position: number;
  tickets_count?: number;
  closed_count?: number;
  archived_at: string | null;
  created_at?: string;
  updated_at?: string;
}

export interface TicketSummary {
  id: number;
  key: string;
  title: string;
  type: string;
  status: string;
  status_label: string;
  priority: string;
  priority_label: string;
}

export interface TicketRelation {
  id: number;
  type: string;
  label: string;
  direction: 'out' | 'in';
  ticket: TicketSummary;
}

export interface Ticket {
  id: number;
  key: string;
  number: number;
  project_id: number;
  project?: Project;
  sprint?: Sprint | null;
  parent?: TicketSummary | null;
  children?: TicketSummary[];
  child_progress?: {
    total?: number;
    closed?: number;
    percent?: number;
  };
  title: string;
  description: string | null;
  type: string;
  type_label: string;
  priority: string;
  priority_label: string;
  status: string;
  status_label: string;
  assignee?: User | null;
  reporter?: User;
  due_date: string | null;
  estimate: number | string | null;
  acceptance_criteria?: string[];
  technical_notes?: string | null;
  expected_behavior?: string | null;
  actual_behavior?: string | null;
  steps_to_reproduce?: string | null;
  labels?: Array<{ id: number; name: string; color: string }>;
  metadata?: Record<string, unknown>;
  relations?: TicketRelation[];
  comments_count?: number;
  attachments_count?: number;
  closed_at: string | null;
  archived_at: string | null;
  created_at?: string;
  updated_at?: string;
}

export interface Comment {
  id: number;
  ticket_id: number;
  parent_id: number | null;
  body: string;
  author?: User;
  edited_at: string | null;
  is_edited: boolean;
  attachments?: Attachment[];
  replies?: Comment[];
  created_at?: string;
  updated_at?: string;
}

export interface Activity {
  id: number;
  action: string;
  label: string;
  field: string | null;
  old_value: string | null;
  new_value: string | null;
  meta?: Record<string, unknown>;
  actor?: User;
  created_at?: string;
}

export interface Attachment {
  id: number;
  ticket_id: number;
  comment_id: number | null;
  original_name: string;
  mime_type: string;
  size: number;
  human_size: string;
  uploader?: User;
  download_url: string;
  created_at?: string;
}

export interface PaginationMeta {
  current_page?: number;
  last_page?: number;
  per_page?: number;
  total?: number;
  from?: number;
  to?: number;
  path?: string;
  pages_fetched?: number;
  returned?: number;
}

export interface PaginationLinks {
  first?: string | null;
  last?: string | null;
  prev?: string | null;
  next?: string | null;
}

export interface PaginatedResponse<T> {
  data: T[];
  links?: PaginationLinks;
  meta?: PaginationMeta;
}

export interface PaginatedResult<T> {
  items: T[];
  meta: PaginationMeta;
}

export interface DownloadedFile {
  data: Uint8Array;
  contentType: string;
  filename?: string;
}
