-- Supabase SQL for embeddings table and match function
create extension if not exists vector;

create table if not exists public.aicc_embeddings (
  id bigserial primary key,
  content_id text not null,
  content_type text not null,
  title text,
  url text,
  chunk_index integer not null,
  chunk_text text not null,
  embedding vector(3072) not null,
  created_at timestamp with time zone default now()
);

create index if not exists aicc_embeddings_embedding_idx on public.aicc_embeddings using ivfflat (embedding vector_cosine_ops);
create index if not exists aicc_embeddings_content_id_idx on public.aicc_embeddings (content_id);

-- RPC for vector similarity search with optional pricing preference
create or replace function public.aicc_match(
  query_embedding vector(3072),
  match_count int default 8,
  prefer_pricing boolean default false
) returns table(
  id bigint,
  content_id text,
  content_type text,
  title text,
  url text,
  chunk_index int,
  chunk_text text,
  similarity float
) language plpgsql as $$
begin
  if prefer_pricing then
    return query
    select e.id, e.content_id, e.content_type, e.title, e.url, e.chunk_index, e.chunk_text,
           1 - (e.embedding <=> query_embedding) as similarity
    from public.aicc_embeddings e
    where (e.content_type ilike '%price%' or e.title ilike '%price%' or e.url ilike '%pricing%')
    order by e.embedding <=> query_embedding
    limit match_count;
  else
    return query
    select e.id, e.content_id, e.content_type, e.title, e.url, e.chunk_index, e.chunk_text,
           1 - (e.embedding <=> query_embedding) as similarity
    from public.aicc_embeddings e
    order by e.embedding <=> query_embedding
    limit match_count;
  end if;
end;
$$;
