-- Rename skill groups to domain groups (tables, column, sequences, indexes, constraints)
ALTER TABLE skill_groups RENAME TO domain_groups;
ALTER SEQUENCE skill_groups_id_seq RENAME TO domain_groups_id_seq;
ALTER INDEX skill_groups_pkey RENAME TO domain_groups_pkey;
ALTER INDEX skill_groups_name_key RENAME TO domain_groups_name_key;

ALTER TABLE user_skill_group_states RENAME TO user_domain_group_states;
ALTER TABLE user_domain_group_states RENAME COLUMN skill_group_id TO domain_group_id;
ALTER SEQUENCE user_skill_group_states_id_seq RENAME TO user_domain_group_states_id_seq;
ALTER INDEX user_skill_group_states_pkey RENAME TO user_domain_group_states_pkey;
ALTER TABLE user_domain_group_states
    RENAME CONSTRAINT user_skill_group_states_user_id_skill_group_id_key
    TO user_domain_group_states_user_id_domain_group_id_key;
ALTER TABLE user_domain_group_states
    RENAME CONSTRAINT user_skill_group_states_skill_group_id_fkey
    TO user_domain_group_states_domain_group_id_fkey;
ALTER TABLE user_domain_group_states
    RENAME CONSTRAINT user_skill_group_states_user_id_fkey
    TO user_domain_group_states_user_id_fkey;
